<?php
declare(strict_types=1);

namespace Petlium;

final class Client
{
    private string $key;
    private string $origin;

    public function __construct(?string $key = null, ?string $baseUrl = null)
    {
        $this->key = $key ?? (string) getenv('PETLIUM_API_KEY');
        if ($this->key !== '' && !preg_match('/^[!-~]+$/D', $this->key)) {
            throw new \InvalidArgumentException('Invalid Petlium key');
        }
        $this->origin = rtrim($baseUrl ?? (getenv('PETLIUM_API_URL') ?: 'https://api.petlium.dev'), '/');
        if (!preg_match('~^(https://[a-zA-Z0-9.-]+|http://(localhost|127\.0\.0\.1))(:[0-9]+)?$~D', $this->origin)) {
            throw new \InvalidArgumentException('Use HTTPS or local development HTTP');
        }
    }

    private static function segment(string $id): string
    {
        if (!preg_match('/^[a-z][a-z0-9]{23}$/D', $id)) {
            throw new \InvalidArgumentException('Invalid Petlium ID');
        }
        return $id;
    }

    private function get(string $path, array $filters): array
    {
        foreach ($filters as $k => $v) {
            if (is_bool($v)) {
                $filters[$k] = $v ? 'true' : 'false';
            }
        }
        $query = http_build_query($filters, '', '&', PHP_QUERY_RFC3986);
        $curl = curl_init($this->origin . '/v1/' . $path . ($query === '' ? '' : '?' . $query));
        $retryAfter = null;
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_HTTPHEADER => $this->key === '' ? [] : ['Authorization: Bearer ' . $this->key],
            CURLOPT_HEADERFUNCTION => static function ($handle, string $line) use (&$retryAfter): int {
                if (stripos($line, 'Retry-After:') === 0) {
                    $retryAfter = trim(substr($line, 12));
                }
                return strlen($line);
            },
        ]);
        $body = curl_exec($curl);
        if ($body === false) {
            throw new \RuntimeException(curl_error($curl));
        }
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        if ($status !== 200) {
            throw new ApiException($status, $retryAfter);
        }
        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    public function listSpecies(array $filters = []): array
    {
        return $this->get('species', $filters);
    }

    public function getSpecies(string $id, array $filters = []): array
    {
        return $this->get('species/' . self::segment($id), $filters);
    }

    public function listBreeds(string $id, array $filters = []): array
    {
        return $this->get('species/' . self::segment($id) . '/breeds', $filters);
    }

    public function getBreed(string $id, array $filters = []): array
    {
        return $this->get('breeds/' . self::segment($id), $filters);
    }

    public function listTaxa(array $filters = []): array
    {
        return $this->get('taxa', $filters);
    }

    public function getTaxon(string $id, array $filters = []): array
    {
        return $this->get('taxa/' . self::segment($id), $filters);
    }

    public function listAnimalColors(array $filters = []): array
    {
        return $this->get('animal-colors', $filters);
    }

    public function listAnimalMeasurements(array $filters = []): array
    {
        return $this->get('animal-measurements', $filters);
    }

    public function listAnimalSizes(array $filters = []): array
    {
        return $this->get('animal-sizes', $filters);
    }

    public function listLifeExpectancy(array $filters = []): array
    {
        return $this->get('life-expectancy', $filters);
    }

    public function listLifeStages(array $filters = []): array
    {
        return $this->get('life-stages', $filters);
    }

    public function listCoatTypes(array $filters = []): array
    {
        return $this->get('coat-types', $filters);
    }

    public function listEyeColors(array $filters = []): array
    {
        return $this->get('eye-colors', $filters);
    }

    public function listDistinctiveFeatures(array $filters = []): array
    {
        return $this->get('distinctive-features', $filters);
    }

    public function listBloodGroups(string $id, array $filters = []): array
    {
        return $this->get('species/' . self::segment($id) . '/blood-groups', $filters);
    }
}
