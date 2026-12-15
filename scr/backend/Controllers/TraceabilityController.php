<?php

declare(strict_types=1);

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

final class TraceabilityController extends Controller
{
    private const EVENT_LABELS = [
        'planting' => 'Gieo trồng',
        'care' => 'Chăm sóc',
        'harvest' => 'Thu hoạch',
        'processing' => 'Sơ chế',
        'packaging' => 'Đóng gói',
        'transport' => 'Vận chuyển',
    ];

    private const REGION_COORDINATES = [
        'tuyen-quang' => [21.82, 105.21],
        'cao-bang' => [22.67, 106.25],
        'thai-nguyen' => [21.59, 105.84],
        'lao-cai' => [22.48, 103.98],
        'dien-bien' => [21.39, 103.02],
        'lang-son' => [21.85, 106.76],
        'lai-chau' => [22.39, 103.47],
        'son-la' => [21.33, 103.91],
        'phu-tho' => [21.30, 105.40],
        'bac-ninh' => [21.18, 106.08],
        'quang-ninh' => [21.00, 107.30],
        'ha-noi' => [21.03, 105.85],
        'hai-phong' => [20.84, 106.69],
        'hung-yen' => [20.65, 106.05],
        'ninh-binh' => [20.25, 105.97],
        'thanh-hoa' => [19.81, 105.78],
        'nghe-an' => [19.23, 104.92],
        'ha-tinh' => [18.34, 105.91],
        'quang-tri' => [16.75, 107.19],
        'hue' => [16.46, 107.59],
        'da-nang' => [16.05, 108.20],
        'quang-ngai' => [15.12, 108.80],
        'gia-lai' => [13.97, 108.00],
        'dak-lak' => [12.67, 108.04],
        'khanh-hoa' => [12.25, 109.19],
        'lam-dong' => [11.94, 108.44],
        'ho-chi-minh' => [10.78, 106.70],
        'dong-nai' => [10.95, 106.82],
        'tay-ninh' => [11.31, 106.10],
        'can-tho' => [10.03, 105.78],
        'vinh-long' => [10.24, 105.96],
        'dong-thap' => [10.46, 105.63],
        'an-giang' => [10.39, 105.44],
        'ca-mau' => [9.18, 105.15],
        'ha-giang' => [22.82, 104.98],
        'quang-nam' => [15.57, 108.00],
        'ben-tre' => [10.24, 106.38],
        'tien-giang' => [10.45, 106.34],
    ];

    public function lookup(): void
    {
        $code = trim((string) ($_GET['batch_code'] ?? ''));
        if ($code === '' || strlen($code) > 100) {
            http_response_code(400);
            $this->view('client/traceability-not-found', [
                'title' => 'Tra cứu nguồn gốc',
                'metaDescription' => 'Tra cứu nguồn gốc nông sản theo mã lô.',
                'batchCode' => '',
                'error' => 'Vui lòng nhập mã lô hợp lệ.',
            ]);
            return;
        }
        redirect('/truy-xuat/' . rawurlencode($code));
    }

    public function show(string $batchCode): void
    {
        $statement = Database::connection()->prepare(
            "SELECT b.*, p.id AS product_id, p.name AS product_name, p.slug AS product_slug,
                    COALESCE(images.image_url, '/public/images/no-image.svg') AS product_image,
                    f.id AS farm_id, f.name AS farm_name, f.address AS farm_address, f.contact_name,
                    f.phone AS farm_phone, f.certifications, f.certification_number,
                    f.certification_expires_at, f.latitude, f.longitude, f.image_url AS farm_image,
                    f.certificate_image_url, r.name AS region_name, r.slug AS region_slug,
                    parent.name AS parent_region_name,
                    (SELECT MIN(COALESCE(wr.confirmed_at, wr.received_at))
                     FROM warehouse_receipt_items wri
                     JOIN warehouse_receipts wr ON wr.id = wri.receipt_id
                     WHERE wri.batch_id = b.id AND wr.status = 'received') AS warehouse_received_at,
                    (SELECT MIN(m.created_at)
                     FROM inventory_movements m
                     WHERE m.batch_id = b.id AND m.movement_type = 'in' AND m.quantity > 0) AS first_stocked_at
             FROM product_batches b
             JOIN products p ON p.id = b.product_id
             LEFT JOIN farms f ON f.id = COALESCE(b.farm_id, p.farm_id)
             LEFT JOIN regions r ON r.id = f.region_id
             LEFT JOIN regions parent ON parent.id = r.parent_id
             LEFT JOIN (
                 SELECT product_id, SUBSTRING_INDEX(GROUP_CONCAT(image_url ORDER BY is_primary DESC, sort_order, id), ',', 1) AS image_url
                 FROM product_images GROUP BY product_id
             ) images ON images.product_id = p.id
             WHERE b.batch_code COLLATE utf8mb4_unicode_ci = CONVERT(:batch_code USING utf8mb4) COLLATE utf8mb4_unicode_ci
             LIMIT 1"
        );
        $statement->execute(['batch_code' => $batchCode]);
        $batch = $statement->fetch();
        if (!$batch) {
            http_response_code(404);
            $this->view('client/traceability-not-found', [
                'title' => 'Không tìm thấy mã lô',
                'metaDescription' => 'Tra cứu nguồn gốc nông sản theo mã lô.',
                'batchCode' => $batchCode,
                'error' => null,
            ]);
            return;
        }

        $this->recordScan((int) $batch['id']);
        $eventsQuery = Database::connection()->prepare(
            'SELECT event_type, event_at, location, description, image_url
             FROM trace_events WHERE batch_id = :batch_id
             ORDER BY sort_order, event_at, id'
        );
        $eventsQuery->execute(['batch_id' => $batch['id']]);
        $events = $eventsQuery->fetchAll();
        foreach ($events as &$event) {
            $event['event_label'] = self::EVENT_LABELS[$event['event_type']] ?? $event['event_type'];
        }
        unset($event);

        $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
        $expiryDate = $this->parseDate((string) ($batch['expires_at'] ?? ''));
        $harvestDate = $this->parseDate((string) $batch['harvested_at']);
        $daysToExpiry = $expiryDate === null
            ? null
            : (int) $today->diff($expiryDate)->format('%r%a');
        $expiryTone = $daysToExpiry === null
            ? 'unknown'
            : ($daysToExpiry < 0 ? 'expired' : ($daysToExpiry < 7 ? 'soon' : 'fresh'));
        $expiryProgress = 0;
        if ($expiryDate !== null && $harvestDate !== null) {
            $productionDays = (int) $harvestDate->diff($expiryDate)->format('%r%a');
            $elapsedDays = (int) $harvestDate->diff($today)->format('%r%a');
            $expiryProgress = $productionDays > 0
                ? (int) round(max(0, min(100, ($elapsedDays / $productionDays) * 100)))
                : ($daysToExpiry < 0 ? 100 : 0);
        }
        $expiryMessage = $daysToExpiry === null
            ? 'Chưa cập nhật hạn dùng'
            : ($daysToExpiry < 0
                ? 'Đã hết hạn ' . abs($daysToExpiry) . ' ngày'
                : 'Còn ' . $daysToExpiry . ' ngày');

        $harvestEventDate = $this->eventDate($events, 'harvest');
        $packagingEventDate = $this->eventDate($events, 'packaging');
        $transportEventDate = $this->eventDate($events, 'transport');
        $inspectionEventDate = $this->eventDate($events, 'processing');
        $firstStockedAt = $batch['first_stocked_at'] ?? null;
        $warehouseReceivedAt = $batch['warehouse_received_at'] ?? null;
        $inspectionDate = $batch['inspection_result'] === 'pending' ? null : $inspectionEventDate;
        if ($inspectionDate === null && $batch['inspection_result'] !== 'pending') {
            $inspectionDate = $warehouseReceivedAt ?: ($firstStockedAt ?: $batch['created_at']);
        }
        $timeline = [
            $this->timelineStep('Thu hoạch', $harvestEventDate ?: (string) $batch['harvested_at']),
            $this->timelineStep('Đóng gói', $packagingEventDate ?: (string) ($batch['packed_at'] ?? '')),
            $this->timelineStep(
                'Nhập kho',
                (string) ($warehouseReceivedAt ?: ($transportEventDate ?: ($firstStockedAt ?: '')))
            ),
            $this->timelineStep('Kiểm định', (string) ($inspectionDate ?: ''), $batch['inspection_result']),
            $this->timelineStep('Lên kệ', (string) ($firstStockedAt ?: '')),
        ];

        $farmAddress = $this->farmAddressLabel($batch);
        $mapCoordinates = $this->mapCoordinates($batch);
        $hasFarm = trim((string) ($batch['farm_name'] ?? '')) !== '';
        $certificationName = trim((string) ($batch['certifications'] ?? ''));
        if (preg_match('/đang\s+(?:được\s+)?xác minh|đang\s+cập nhật|chưa\s+(?:cập nhật|có thông tin)|thông tin\s+đang\s+cập nhật/iu', $certificationName) === 1) {
            $certificationName = '';
        }
        $certificationNumber = trim((string) ($batch['certification_number'] ?? ''));
        $hasCertification = $certificationName !== ''
            || $certificationNumber !== ''
            || trim((string) ($batch['certificate_image_url'] ?? '')) !== '';
        $isInspected = $batch['inspection_result'] !== 'pending';
        $isUnexpired = $daysToExpiry !== null && $daysToExpiry >= 0;
        $isVerified = $hasFarm
            && $batch['inspection_result'] === 'passed'
            && $isUnexpired
            && $batch['status'] !== 'recalled';
        $statusLabels = [
            'selling' => 'Đang bán',
            'suspended' => 'Tạm ngưng',
            'recalled' => 'Đã thu hồi',
            'ended' => 'Đã hết',
        ];
        $inspectionLabels = ['pending' => 'Đang chờ kiểm định', 'passed' => 'Đạt', 'failed' => 'Không đạt'];
        $this->view('client/traceability', [
            'title' => 'Truy xuất lô ' . $batch['batch_code'],
            'metaDescription' => 'Thông tin truy xuất nguồn gốc sản phẩm ' . $batch['product_name'] . ', mã lô ' . $batch['batch_code'] . '.',
            'batch' => $batch,
            'timeline' => $timeline,
            'farmAddress' => $farmAddress,
            'mapCoordinates' => $mapCoordinates,
            'mapLocationLabel' => $farmAddress ?: (string) ($batch['region_name'] ?? ''),
            'certificationName' => $certificationName,
            'certificationNumber' => $certificationNumber,
            'hasCertification' => $hasCertification,
            'daysToExpiry' => $daysToExpiry,
            'expiryTone' => $expiryTone,
            'expiryMessage' => $expiryMessage,
            'expiryProgress' => $expiryProgress,
            'expiresAtLabel' => $this->parseDate((string) ($batch['expires_at'] ?? ''))?->format('d/m/Y'),
            'certificationExpiresAtLabel' => $this->parseDate((string) ($batch['certification_expires_at'] ?? ''))?->format('d/m/Y'),
            'isVerified' => $isVerified,
            'hasFarm' => $hasFarm,
            'isInspected' => $isInspected,
            'isUnexpired' => $isUnexpired,
            'batchStatusLabel' => $statusLabels[$batch['status']] ?? $batch['status'],
            'inspectionLabel' => $inspectionLabels[$batch['inspection_result']] ?? $batch['inspection_result'],
            'scanCount' => $this->scanCount((int) $batch['id']),
            'qrUrl' => url('/qr/' . rawurlencode((string) $batch['batch_code'])),
        ]);
    }

    private function eventDate(array $events, string $eventType): ?string
    {
        $eventDate = null;
        foreach ($events as $event) {
            if ($event['event_type'] === $eventType
                && ($eventDate === null || strcmp((string) $event['event_at'], $eventDate) > 0)) {
                $eventDate = (string) $event['event_at'];
            }
        }
        return $eventDate;
    }

    private function timelineStep(string $label, string $date, ?string $inspectionResult = null): array
    {
        $parsedDate = $this->parseDate($date);
        $details = match ($inspectionResult) {
            'passed' => 'Kết quả kiểm định: Đạt',
            'failed' => 'Kết quả kiểm định: Không đạt',
            default => '',
        };
        return [
            'label' => $label,
            'date' => $parsedDate?->format('d/m/Y'),
            'complete' => $parsedDate !== null,
            'details' => $details,
        ];
    }

    private function parseDate(string $value): ?DateTimeImmutable
    {
        $value = substr(trim($value), 0, 10);
        if ($value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }
        return $date;
    }

    private function farmAddressLabel(array $batch): string
    {
        $address = trim((string) ($batch['farm_address'] ?? ''));
        $parts = array_filter([
            trim((string) ($batch['region_name'] ?? '')),
            trim((string) ($batch['parent_region_name'] ?? '')),
        ]);
        foreach ($parts as $part) {
            $regionWithoutType = preg_replace('/^(?:thành phố|tỉnh|tp\.?)\s+/iu', '', $part) ?? $part;
            $alreadyIncluded = mb_stripos($address, $part, 0, 'UTF-8') !== false
                || mb_stripos($address, $regionWithoutType, 0, 'UTF-8') !== false;
            if ($address === '' || !$alreadyIncluded) {
                $address = $address === '' ? $part : $address . ', ' . $part;
            }
        }
        return $address;
    }

    private function mapCoordinates(array $batch): ?array
    {
        $latitude = $batch['latitude'] ?? null;
        $longitude = $batch['longitude'] ?? null;
        if (is_numeric($latitude) && is_numeric($longitude)
            && (float) $latitude >= -90 && (float) $latitude <= 90
            && (float) $longitude >= -180 && (float) $longitude <= 180) {
            return ['latitude' => (float) $latitude, 'longitude' => (float) $longitude, 'zoom' => 14];
        }
        $regionSlug = (string) ($batch['region_slug'] ?? '');
        if (!isset(self::REGION_COORDINATES[$regionSlug])) {
            return null;
        }
        return [
            'latitude' => self::REGION_COORDINATES[$regionSlug][0],
            'longitude' => self::REGION_COORDINATES[$regionSlug][1],
            'zoom' => 9,
        ];
    }

    public function qr(string $batchCode): Response
    {
        $statement = Database::connection()->prepare(
            'SELECT batch_code FROM product_batches WHERE batch_code = :batch_code LIMIT 1'
        );
        $statement->execute(['batch_code' => $batchCode]);
        $storedCode = $statement->fetchColumn();
        if ($storedCode === false) {
            return new Response('Not found', 404, ['Content-Type' => 'text/plain; charset=UTF-8']);
        }

        $targetUrl = absolute_url('/truy-xuat/' . rawurlencode((string) $storedCode));
        $renderer = new ImageRenderer(new RendererStyle(320, 8), new SvgImageBackEnd());
        $svg = (new Writer($renderer))->writeString($targetUrl);
        $filename = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) $storedCode) . '.svg';
        return new Response($svg, 200, [
            'Content-Type' => 'image/svg+xml; charset=UTF-8',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function recordScan(int $batchId): void
    {
        $database = Database::connection();
        $remoteIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $ipHash = hash('sha256', $remoteIp);
        $userAgent = trim((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));
        $database->beginTransaction();
        try {
            $lock = $database->prepare('SELECT id FROM product_batches WHERE id = :id FOR UPDATE');
            $lock->execute(['id' => $batchId]);
            $recent = $database->prepare(
                'SELECT id FROM trace_scans
                 WHERE batch_id = :batch_id AND ip_hash = :ip_hash
                   AND scanned_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                 LIMIT 1'
            );
            $recent->execute(['batch_id' => $batchId, 'ip_hash' => $ipHash]);
            if (!$recent->fetch()) {
                $database->prepare(
                    'INSERT INTO trace_scans (batch_id, ip_hash, user_agent)
                     VALUES (:batch_id, :ip_hash, :user_agent)'
                )->execute([
                    'batch_id' => $batchId,
                    'ip_hash' => $ipHash,
                    'user_agent' => $userAgent === '' ? null : mb_substr($userAgent, 0, 200, 'UTF-8'),
                ]);
            }
            $database->commit();
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            throw $exception;
        }
    }

    private function scanCount(int $batchId): int
    {
        $statement = Database::connection()->prepare('SELECT COUNT(*) FROM trace_scans WHERE batch_id = :batch_id');
        $statement->execute(['batch_id' => $batchId]);
        return (int) $statement->fetchColumn();
    }
}
