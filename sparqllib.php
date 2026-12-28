<?php

/**
 * Lightweight SPARQL HTTP helper for Fuseki JSON responses.
 */

$GLOBALS['sparql_errno'] = null;
$GLOBALS['sparql_error'] = null;

function sparql_get($endpoint, $query)
{
    $GLOBALS['sparql_errno'] = null;
    $GLOBALS['sparql_error'] = null;

    $url = rtrim($endpoint, '/') . '?query=' . urlencode($query);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_HTTPHEADER => ['Accept: application/sparql-results+json'],
        ]);
        $body = curl_exec($ch);

        if ($body === false) {
            $GLOBALS['sparql_errno'] = curl_errno($ch);
            $GLOBALS['sparql_error'] = curl_error($ch);
            curl_close($ch);
            return [];
        }

        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($status !== 200) {
            $GLOBALS['sparql_errno'] = $status;
            $GLOBALS['sparql_error'] = 'SPARQL endpoint returned HTTP ' . $status;
            return [];
        }
    } else {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 15,
                'header' => "Accept: application/sparql-results+json\r\n",
            ],
        ]);
        $body = @file_get_contents($url, false, $context);

        if ($body === false) {
            $GLOBALS['sparql_errno'] = -1;
            $GLOBALS['sparql_error'] = 'Tidak dapat terhubung ke SPARQL endpoint.';
            return [];
        }
    }

    $json = json_decode($body, true);
    if (!is_array($json) || !isset($json['results']['bindings'])) {
        $GLOBALS['sparql_errno'] = -1;
        $GLOBALS['sparql_error'] = 'Respons SPARQL tidak valid.';
        return [];
    }

    $rows = [];
    foreach ($json['results']['bindings'] as $binding) {
        $row = [];
        foreach ($binding as $name => $value) {
            $row[$name] = $value['value'] ?? '';
            $row[$name . '.type'] = $value['type'] ?? '';
        }
        $rows[] = $row;
    }

    return $rows;
}

function sparql_errno()
{
    return $GLOBALS['sparql_errno'];
}

function sparql_error()
{
    return $GLOBALS['sparql_error'];
}
