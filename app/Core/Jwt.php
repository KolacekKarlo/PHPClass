<?php
declare(strict_types=1);
 
namespace App\Core;
 
final class Jwt
{
  private static function b64url(string $data): string
  {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
  }
 
  private static function b64urlDecode(string $data): string
  {
    $base64 = strtr($data, '-_', '+/');
    $padding = strlen($base64) % 4;
    if ($padding !== 0) {
      $base64 .= str_repeat('=', 4 - $padding);
    }
 
    $decoded = base64_decode($base64, true);
    if ($decoded === false) {
      throw new \RuntimeException('Neispravan Base64URL podatak');
    }
 
    return $decoded;
  }
 
  private static function secret(): string
  {
    $secret = (string) getenv('JWT_SECRET');
    if ($secret === '') {
      throw new \RuntimeException('JWT_SECRET nije postavljen u .env');
    }
 
    return $secret;
  }
 
  public static function encode(array $payload): string
  {
    $headerJson = json_encode(['alg' => 'HS256', 'typ' => 'JWT'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
 
    if ($headerJson === false || $payloadJson === false) {
      throw new \RuntimeException('Ne mogu kodirati JWT payload');
    }
 
    $header = self::b64url($headerJson);
    $payloadPart = self::b64url($payloadJson);
    $signature = self::b64url(hash_hmac('sha256', $header . '.' . $payloadPart, self::secret(), true));
 
    return $header . '.' . $payloadPart . '.' . $signature;
  }
 
  public static function decode(string $token): array
  {
    $parts = explode('.', $token);
    if (count($parts) !== 3) {
      throw new \RuntimeException('Neispravan format tokena');
    }
 
    [$header, $payload, $sig] = $parts;
 
    $expected = self::b64url(hash_hmac('sha256', $header . '.' . $payload, self::secret(), true));
    if (!hash_equals($expected, $sig)) {
      throw new \RuntimeException('Neispravan potpis tokena');
    }
 
    $decoded = json_decode(self::b64urlDecode($payload), true);
    if (!is_array($decoded)) {
      throw new \RuntimeException('Neispravan payload');
    }
 
    if (isset($decoded['exp']) && (int) $decoded['exp'] < time()) {
      throw new \RuntimeException('Token je istekao');
    }
 
    return $decoded;
  }
}