<?php

/**
 * Dolibarr-independent rules of the Letsfix REST API (roles, pagination, idempotency, masking, validation).
 */
class LetsfixTicketsApiException extends Exception
{
    public function getHttpCode()
    {
        return $this->getCode();
    }
}

class LetsfixTicketsApiCore
{
    const MAX_LIMIT = 1000;
    const MAX_ATTACHMENT_BYTES = 10485760;
    const ATTACHMENT_EXTENSIONS = array('pdf', 'png', 'jpg', 'jpeg', 'gif', 'txt', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'zip', 'mp4', 'mov');
    const STATUSES = array(
        'new' => 0,
        'read' => 1,
        'assigned' => 2,
        'in_progress' => 3,
        'waiting_customer' => 5,
        'waiting_internal' => 7,
        'closed' => 8,
        'canceled' => 9,
    );
    const RESTRICTED_FIELDS = array('internal_notes', 'ip_address', 'auth_code', 'misc', 'prev_assignee', 'live_agents');
    const FILTERS = array('all', 'unresolved', 'unassigned', 'mine', 'closed');

    public static function resolveRole(array $flags)
    {
        if (empty($flags['read']) && empty($flags['write']) && empty($flags['admin'])) {
            return 'none';
        }
        if (!empty($flags['socid'])) {
            return 'customer';
        }
        if (!empty($flags['admin'])) {
            return 'admin';
        }
        if (!empty($flags['write'])) {
            return 'technician';
        }
        return 'customer';
    }

    public static function isStaff($role)
    {
        return in_array($role, array('technician', 'admin'), true);
    }

    public static function pagination($limit, $offset)
    {
        $limit = (int) $limit;
        $offset = (int) $offset;
        if ($limit < 1 || $limit > self::MAX_LIMIT || $offset < 0) {
            throw new LetsfixTicketsApiException('Invalid pagination values', 400);
        }
        return array('limit' => $limit, 'offset' => $offset);
    }

    public static function isStagingHost($host, $configuredHosts)
    {
        $host = strtolower(trim((string) $host));
        $host = preg_replace('/:\\d+$/', '', $host);
        if ($host === '') {
            return false;
        }

        $configured = array();
        foreach (explode(',', (string) $configuredHosts) as $entry) {
            $entry = strtolower(trim($entry));
            if ($entry !== '') {
                $configured[] = $entry;
            }
        }
        if (in_array($host, $configured, true)) {
            return true;
        }

        return empty($configured) && stripos($host, 'stg.') === 0;
    }

    public static function executeWrite($store, $method, $route, $role, $key, array $payload, $operation)
    {
        $key = trim((string) $key);
        if ($key === '' || strlen($key) > 128) {
            throw new LetsfixTicketsApiException('idempotency_key is required (max 128 chars)', 400);
        }
        if (!self::isStaff($role)) {
            throw new LetsfixTicketsApiException('Forbidden', 403);
        }

        $opKey = strtoupper(trim($method)).' '.trim($route);
        $hash = hash('sha256', json_encode(self::sortRecursive($payload)));
        $entry = $store->find($key);
        if ($entry !== null) {
            if (empty($entry['response'])) {
                throw new LetsfixTicketsApiException('Idempotency operation in progress', 409);
            }
            if ($entry['operation'] !== $opKey) {
                throw new LetsfixTicketsApiException('Idempotency key reused across routes', 409);
            }
            if ($entry['payload_hash'] !== $hash) {
                throw new LetsfixTicketsApiException('Idempotency key reused with a different payload', 409);
            }
            return $entry['response'];
        }

        if (method_exists($store, 'tryClaim')) {
            $claimed = $store->tryClaim($key, array(
                'operation' => $opKey,
                'payload_hash' => $hash,
                'response' => null,
            ));
            if (! $claimed) {
                throw new LetsfixTicketsApiException('Idempotency operation in progress', 409);
            }
        }

        try {
            $response = call_user_func($operation);
        } catch (Throwable $e) {
            if (method_exists($store, 'releaseClaim')) {
                $store->releaseClaim($key);
            }
            throw $e;
        }
        $store->save($key, array('operation' => $opKey, 'payload_hash' => $hash, 'response' => $response));
        return $response;
    }

    public static function mask($role, array $payload)
    {
        if (self::isStaff($role)) {
            return $payload;
        }
        foreach (self::RESTRICTED_FIELDS as $field) {
            unset($payload[$field]);
        }
        if (isset($payload['threads']) && is_array($payload['threads'])) {
            $payload['threads'] = array_values(array_filter($payload['threads'], function ($thread) {
                return empty($thread['is_internal']);
            }));
        }
        return $payload;
    }

    public static function nativeStatus($code)
    {
        if (!isset(self::STATUSES[$code])) {
            throw new LetsfixTicketsApiException('Unknown status: '.$code, 400);
        }
        return self::STATUSES[$code];
    }

    public static function statusCode($native)
    {
        $code = array_search((int) $native, self::STATUSES, true);
        return $code === false ? 'unknown' : $code;
    }

    public static function validateTicketPayload(array $payload)
    {
        if (!isset($payload['subject']) || trim((string) $payload['subject']) === '' || strlen((string) $payload['subject']) > 255) {
            throw new LetsfixTicketsApiException('subject is required (max 255 chars)', 400);
        }
        if (!isset($payload['message']) || trim((string) $payload['message']) === '') {
            throw new LetsfixTicketsApiException('message is required', 400);
        }
        if (isset($payload['status'])) {
            self::nativeStatus((string) $payload['status']);
        }
    }

    public static function validateAttachment($filename, $size)
    {
        $filename = (string) $filename;
        if ($filename === '' || $filename !== basename(str_replace('\\', '/', $filename)) || strpos($filename, '..') !== false) {
            throw new LetsfixTicketsApiException('Invalid attachment filename', 400);
        }
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($ext, self::ATTACHMENT_EXTENSIONS, true)) {
            throw new LetsfixTicketsApiException('Attachment type not allowed', 400);
        }
        if ($size < 1 || $size > self::MAX_ATTACHMENT_BYTES) {
            throw new LetsfixTicketsApiException('Attachment size out of range', 400);
        }
    }

    private static function sortRecursive(array $data)
    {
        foreach ($data as $k => $v) {
            if (is_array($v)) {
                $data[$k] = self::sortRecursive($v);
            }
        }
        ksort($data);
        return $data;
    }
}
