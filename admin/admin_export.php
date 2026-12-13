<?php
/**
 * admin/admin_export.php
 * ส่งออกข้อมูลรายงานสำหรับ Super Admin เป็นไฟล์ Excel (.xlsx) สวยงามระดับมืออาชีพ
 * สไตล์เดียวกับ dashboard_export.php (ระบบร้านค้า) พร้อมรองรับตัวกรองปีและเดือน
 */

ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

// ตรวจสอบสิทธิ์ Super Admin
$userId = (int) ($_SESSION['user_id'] ?? 0);
$role = $_SESSION['role'] ?? '';
if (!$userId || $role !== 'super_admin') {
    ob_end_clean();
    http_response_code(403);
    exit('Forbidden: Super Admin only');
}

$type = $_GET['type'] ?? 'orders';
$selectedYear = isset($_GET['year']) && $_GET['year'] !== '' ? (int) $_GET['year'] : (int) date('Y');
$selectedMonth = isset($_GET['month']) && $_GET['month'] !== '' ? (int) $_GET['month'] : null;
$dateLabel = date('Ymd_His');

$thaiMonths = [
    1 => 'มกราคม',
    2 => 'กุมภาพันธ์',
    3 => 'มีนาคม',
    4 => 'เมษายน',
    5 => 'พฤษภาคม',
    6 => 'มิถุนายน',
    7 => 'กรกฎาคม',
    8 => 'สิงหาคม',
    9 => 'กันยายน',
    10 => 'ตุลาคม',
    11 => 'พฤศจิกายน',
    12 => 'ธันวาคม'
];
$periodLabel = "ปี {$selectedYear}" . ($selectedMonth ? " (เดือน {$thaiMonths[$selectedMonth]})" : ' (ตลอดทั้งปี)');

/**
 * จัดรูปแบบ Worksheet ให้สวยงามระดับมืออาชีพ (มาตรฐานเดียวกับหน้าร้านค้า)
 */
function buildStyledWorksheet(Worksheet $sheet, string $title, string $subtitle, array $rows, array $sumCols = []): void
{
    $sheet->setShowGridLines(true);

    if (empty($rows)) {
        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', '🌿  ' . $title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('FFFFFF');
        $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A34');
        $sheet->getRowDimension(1)->setRowHeight(36);
        $sheet->setCellValue('A3', '(ไม่พบข้อมูลในช่วงเวลาหรือเงื่อนไขที่เลือก)');
        return;
    }

    $headers = array_keys($rows[0]);
    $totalCols = count($headers);
    $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);

    // ── Row 1: Title Banner ──────────────────────────────────────────────────
    $sheet->mergeCells("A1:{$lastColLetter}1");
    $sheet->setCellValue('A1', '🌿  ' . $title);
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setRGB('FFFFFF');
    $sheet->getStyle('A1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A34'); // Wanawan Admin Dark Forest
    $sheet
        ->getStyle('A1')
        ->getAlignment()
        ->setVertical(Alignment::VERTICAL_CENTER)
        ->setHorizontal(Alignment::HORIZONTAL_LEFT)
        ->setIndent(1);
    $sheet->getRowDimension(1)->setRowHeight(36);

    // ── Row 2: Subtitle / Metadata ──────────────────────────────────────────
    $sheet->mergeCells("A2:{$lastColLetter}2");
    $sheet->setCellValue('A2', $subtitle . '  ·  จำนวน ' . number_format(count($rows)) . ' รายการ');
    $subFont = $sheet->getStyle('A2')->getFont();
    $subFont->setSize(9)->setItalic(true);
    $subFont->getColor()->setRGB('64748B');
    $sheet->getStyle('A2')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
    $sheet->getStyle('A2')->getAlignment()->setVertical(Alignment::VERTICAL_CENTER)->setIndent(1);
    $sheet->getRowDimension(2)->setRowHeight(20);

    // Row 3 เว้นระยะห่าง
    $sheet->getRowDimension(3)->setRowHeight(10);

    // ── Row 4: Table Headers ────────────────────────────────────────────────
    $headerRow = 4;
    $sheet->getRowDimension($headerRow)->setRowHeight(28);
    foreach ($headers as $idx => $hName) {
        $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
        $cellCoord = "{$colLetter}{$headerRow}";
        $sheet->setCellValue($cellCoord, $hName);

        $style = $sheet->getStyle($cellCoord);
        $style->getFont()->setBold(true)->setSize(10)->getColor()->setRGB('FFFFFF');
        $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('23584F'); // Forest Green Admin Header
        $style
            ->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER)
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setWrapText(false);
    }

    // ── Data Rows (Row 5 เป็นต้นไป) ─────────────────────────────────────────
    $currentRow = 5;
    $borderThin = [
        'borders' => [
            'allBorders' => [
                'borderStyle' => Border::BORDER_THIN,
                'color' => ['rgb' => 'E2E8F0']
            ]
        ]
    ];

    foreach ($rows as $row) {
        $sheet->getRowDimension($currentRow)->setRowHeight(22);
        $isOdd = $currentRow % 2 !== 0;
        $rowBgColor = $isOdd ? 'F8FAFC' : 'FFFFFF';

        $colIdx = 1;
        foreach ($row as $colName => $val) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $cellCoord = "{$colLetter}{$currentRow}";
            $cellStyle = $sheet->getStyle($cellCoord);

            // Default zebra striping
            $cellStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($rowBgColor);
            $cellStyle->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            $lowerCol = mb_strtolower($colName);
            $valStr = (string) $val;

            // 1) สถานะ (Status Badges)
            if (str_contains($lowerCol, 'สถานะ')) {
                $sheet->setCellValueExplicit($cellCoord, $valStr, DataType::TYPE_STRING);
                $cellStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                // เขียว: ชำระแล้ว / จัดส่งแล้ว / ส่งถึงแล้ว / วางขาย / อนุมัติแล้ว
                if (
                    in_array(
                        $valStr,
                        [
                            'ชำระแล้ว',
                            'จัดส่งแล้ว',
                            'ส่งถึงแล้ว',
                            'วางขาย',
                            'อนุมัติแล้ว',
                            'paid',
                            'delivered',
                            'available',
                            'approved'
                        ],
                        true
                    )
                ) {
                    $cellStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DCFCE7');
                    $cellStyle->getFont()->setBold(true)->getColor()->setRGB('15803D');
                }
                // แดง: ยกเลิก / ปฏิเสธ / หมด / คืนเงินแล้ว
                elseif (
                    in_array($valStr, ['ยกเลิก', 'ปฏิเสธ', 'หมด', 'คืนเงินแล้ว', 'cancelled', 'rejected', 'sold_out'], true)
                ) {
                    $cellStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEE2E2');
                    $cellStyle->getFont()->setBold(true)->getColor()->setRGB('B91C1C');
                }
                // ส้ม/เหลือง: รอชำระ / รอตรวจสอบสลิป / รอตรวจสอบ / รอเตรียม / กำลังเตรียม
                elseif (
                    in_array(
                        $valStr,
                        [
                            'รอชำระ',
                            'รอตรวจสอบสลิป',
                            'รอตรวจสอบ',
                            'รอเตรียม',
                            'กำลังเตรียม',
                            'pending',
                            'reviewing',
                            'packing'
                        ],
                        true
                    )
                ) {
                    $cellStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('FEF3C7');
                    $cellStyle->getFont()->setBold(true)->getColor()->setRGB('B45309');
                }
                // อื่นๆ
                else {
                    $cellStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F1F5F9');
                    $cellStyle->getFont()->getColor()->setRGB('475569');
                }
            }
            // 2) ตัวเลขการเงิน (บาท / ราคา / ยอด / รายได้ / gp / ส่วนแบ่ง / ค่าจัดส่ง)
            elseif (
                str_contains($lowerCol, 'บาท') ||
                str_contains($lowerCol, 'ราคา') ||
                str_contains($lowerCol, 'ยอด') ||
                str_contains($lowerCol, 'รายได้') ||
                str_contains($lowerCol, 'gp') ||
                str_contains($lowerCol, 'ค่าจัดส่ง')
            ) {
                $numVal = is_numeric($val) ? (float) $val : 0.0;
                $sheet->setCellValueExplicit($cellCoord, $numVal, DataType::TYPE_NUMERIC);
                $cellStyle->getNumberFormat()->setFormatCode('#,##0.00');
                $cellStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
            // 3) ตัวเลขจำนวนนับ (ออเดอร์, เล่ม, สต็อก, จำนวน, ครั้ง, อันดับ)
            elseif (
                str_contains($lowerCol, 'จำนวน') ||
                str_contains($lowerCol, 'สต็อก') ||
                str_contains($lowerCol, 'เล่ม') ||
                str_contains($lowerCol, 'ครั้ง') ||
                str_contains($lowerCol, 'อันดับ')
            ) {
                $intVal = is_numeric($val) ? (int) $val : 0;
                $sheet->setCellValueExplicit($cellCoord, $intVal, DataType::TYPE_NUMERIC);
                $cellStyle->getNumberFormat()->setFormatCode('#,##0');
                $cellStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
            // 4) เลขคำสั่งซื้อ / รหัส / พัสดุ / เลขบัญชี (ต้องเป็น Text เพื่อไม่ให้กลายเป็น E+12)
            elseif (
                str_contains($lowerCol, 'เลข') ||
                str_contains($lowerCol, 'รหัส') ||
                str_contains($lowerCol, 'พัสดุ') ||
                str_contains($lowerCol, 'บัญชี') ||
                str_contains($lowerCol, 'order_number')
            ) {
                $sheet->setCellValueExplicit($cellCoord, $valStr, DataType::TYPE_STRING);
                $cellStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            // 5) วันที่ / เดือน / ปี
            elseif (str_contains($lowerCol, 'วัน') || str_contains($lowerCol, 'ปี') || str_contains($lowerCol, 'เดือน')) {
                $sheet->setCellValueExplicit($cellCoord, $valStr, DataType::TYPE_STRING);
                $cellStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            // 6) ข้อความทั่วไป
            else {
                $sheet->setCellValueExplicit($cellCoord, $valStr, DataType::TYPE_STRING);
                $cellStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            }

            $colIdx++;
        }
        $currentRow++;
    }

    // ขอบตาราง
    $sheet->getStyle("A4:{$lastColLetter}" . ($currentRow - 1))->applyFromArray($borderThin);

    // ── แถวรวมยอด (Summary Footer Row) ───────────────────────────────────────
    if (!empty($sumCols)) {
        $sheet->getRowDimension($currentRow)->setRowHeight(25);
        $sheet->setCellValue("A{$currentRow}", 'รวมทั้งหมด');
        $sheet
            ->getStyle("A{$currentRow}")
            ->getFont()
            ->setBold(true)
            ->getColor()
            ->setRGB('1E293B');
        $sheet
            ->getStyle("A{$currentRow}")
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        foreach ($headers as $idx => $hName) {
            $colLetter = Coordinate::stringFromColumnIndex($idx + 1);
            $cellCoord = "{$colLetter}{$currentRow}";
            $cellStyle = $sheet->getStyle($cellCoord);

            $cellStyle->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E2E8F0');
            $cellStyle->getFont()->setBold(true)->getColor()->setRGB('1E293B');
            $cellStyle->getAlignment()->setVertical(Alignment::VERTICAL_CENTER);

            if (in_array($hName, $sumCols, true)) {
                $startData = 5;
                $endData = $currentRow - 1;
                $sheet->setCellValue($cellCoord, "=SUM({$colLetter}{$startData}:{$colLetter}{$endData})");
                $cellStyle->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

                if (
                    str_contains(mb_strtolower($hName), 'บาท') ||
                    str_contains(mb_strtolower($hName), 'ยอด') ||
                    str_contains(mb_strtolower($hName), 'รายได้') ||
                    str_contains(mb_strtolower($hName), 'ราคา')
                ) {
                    $cellStyle->getNumberFormat()->setFormatCode('#,##0.00');
                } else {
                    $cellStyle->getNumberFormat()->setFormatCode('#,##0');
                }
            }
        }

        $summaryBorders = [
            'borders' => [
                'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => '94A3B8']],
                'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['rgb' => '475569']],
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]
            ]
        ];
        $sheet->getStyle("A{$currentRow}:{$lastColLetter}{$currentRow}")->applyFromArray($summaryBorders);
    }

    // Freeze Pane ตรึงหัวตาราง
    $sheet->freezePane('A5');

    // Auto-fit Columns
    foreach (range(1, $totalCols) as $cIdx) {
        $colLetter = Coordinate::stringFromColumnIndex($cIdx);
        $sheet->getColumnDimension($colLetter)->setAutoSize(true);
    }
}

/**
 * ส่งออกไฟล์ Excel (.xlsx) และส่ง response สู่ Browser
 */
function sendXlsx(Spreadsheet $spreadsheet, string $filename): void
{
    ob_end_clean();
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0, no-cache, must-revalidate');
    header('Pragma: no-cache');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit();
}

// ─────────────────────────────────────────────────────────────────────────────
// 1. ส่งออกประวัติคำสั่งซื้อทั้งระบบ (Orders Export)
// ─────────────────────────────────────────────────────────────────────────────
if ($type === 'orders') {
    $whereSql = 'WHERE 1=1';
    $params = [];

    if ($selectedYear) {
        $whereSql .= ' AND YEAR(o.created_at) = ?';
        $params[] = $selectedYear;
    }
    if ($selectedMonth) {
        $whereSql .= ' AND MONTH(o.created_at) = ?';
        $params[] = $selectedMonth;
    }

    $stmt = $pdo->prepare("
        SELECT
            o.order_number                              AS 'เลขคำสั่งซื้อ',
            DATE_FORMAT(o.created_at,'%d/%m/%Y %H:%i')  AS 'วันที่สั่งซื้อ',
            COALESCE(NULLIF(u.display_name,''), u.email) AS 'ลูกค้า (ผู้ซื้อ)',
            u.email                                     AS 'อีเมลลูกค้า',
            COALESCE(o.shipping_phone, '-')             AS 'เบอร์โทรผู้รับ',
            CASE b.seller_type 
                WHEN 'publisher' THEN CONCAT('สำนักพิมพ์ ', COALESCE(p.company_name, '-'))
                WHEN 'shop' THEN CONCAT('ร้าน ', COALESCE(s.shop_name, '-'))
                ELSE COALESCE(NULLIF(su.display_name,''), su.email, 'ผู้ขายทั่วไป')
            END                                         AS 'ร้านค้า / ผู้ขาย',
            b.title                                     AS 'ชื่อหนังสือ',
            oi.quantity                                 AS 'จำนวน (เล่ม)',
            oi.price_at_purchase                        AS 'ราคา/เล่ม (บาท)',
            (oi.quantity * oi.price_at_purchase)        AS 'ยอดรวมสินค้า (บาท)',
            COALESCE(o.shipping_fee, 0)                 AS 'ค่าจัดส่ง (บาท)',
            COALESCE(o.total_amount, (oi.quantity * oi.price_at_purchase)) AS 'ยอดชำระสุทธิ (บาท)',
            CASE o.payment_status 
                WHEN 'paid' THEN 'ชำระแล้ว' 
                WHEN 'pending' THEN 'รอชำระ' 
                WHEN 'reviewing' THEN 'รอตรวจสอบสลิป' 
                WHEN 'cancelled' THEN 'ยกเลิก' 
                ELSE o.payment_status 
            END                                         AS 'สถานะชำระเงิน',
            CASE o.shipping_status 
                WHEN 'pending' THEN 'รอเตรียม' 
                WHEN 'packing' THEN 'กำลังเตรียม' 
                WHEN 'shipped' THEN 'จัดส่งแล้ว' 
                WHEN 'delivered' THEN 'ส่งถึงแล้ว' 
                ELSE o.shipping_status 
            END                                         AS 'สถานะจัดส่ง',
            COALESCE(NULLIF(o.shipping_courier,''), '-') AS 'ขนส่ง',
            COALESCE(NULLIF(o.tracking_number,''), '-')  AS 'เลขพัสดุ'
        FROM order_items oi
        JOIN orders o ON o.order_id = oi.order_id
        JOIN books  b ON b.book_id  = oi.book_id
        JOIN users  u ON u.user_id  = o.user_id
        LEFT JOIN publishers p ON (b.seller_type = 'publisher' AND b.seller_id = p.publisher_id)
        LEFT JOIN shops s ON (b.seller_type = 'shop' AND b.seller_id = s.shop_id)
        LEFT JOIN users su ON (b.seller_type = 'user' AND b.seller_id = su.user_id)
        $whereSql
        ORDER BY o.created_at DESC
        LIMIT 10000
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('คำสั่งซื้อทั้งระบบ');

    buildStyledWorksheet(
        $sheet,
        'รายงานประวัติคำสั่งซื้อทั้งระบบ (Platform Orders History)',
        "ผู้จัดทำ: Super Admin  ·  ช่วงเวลา: {$periodLabel}  ·  วันที่ออกรายงาน: " . date('d/m/Y H:i'),
        $rows,
        ['จำนวน (เล่ม)', 'ยอดรวมสินค้า (บาท)', 'ยอดชำระสุทธิ (บาท)']
    );

    sendXlsx($spreadsheet, "admin_orders_{$selectedYear}_{$dateLabel}.xlsx");
}

// ─────────────────────────────────────────────────────────────────────────────
// 2. ส่งออกรายการสินค้าและสต็อกทั้งระบบ (Platform Stock Inventory Export)
// ─────────────────────────────────────────────────────────────────────────────
if ($type === 'stock') {
    $stmt = $pdo->prepare("
        SELECT
            b.book_id                                   AS 'รหัสหนังสือ',
            b.title                                     AS 'ชื่อหนังสือ',
            b.author                                    AS 'ผู้แต่ง',
            CASE b.seller_type
                WHEN 'publisher' THEN 'สำนักพิมพ์'
                WHEN 'shop' THEN 'ร้านหนังสือมือสอง'
                ELSE 'ผู้ขายบุคคล'
            END                                         AS 'ประเภทผู้ขาย',
            CASE b.seller_type 
                WHEN 'publisher' THEN COALESCE(p.company_name, '-')
                WHEN 'shop' THEN COALESCE(s.shop_name, '-')
                ELSE COALESCE(NULLIF(su.display_name,''), su.email, '-')
            END                                         AS 'ชื่อผู้ขาย / ร้านค้า',
            COALESCE(NULLIF(b.category,''), '-')        AS 'หมวดหมู่',
            b.price                                     AS 'ราคา (บาท)',
            b.stock_quantity                            AS 'สต็อกคงเหลือ (เล่ม)',
            CASE b.status 
                WHEN 'available' THEN 'วางขาย' 
                WHEN 'hidden' THEN 'ซ่อน' 
                WHEN 'sold_out' THEN 'หมด' 
                ELSE b.status 
            END                                         AS 'สถานะสินค้า',
            DATE_FORMAT(b.created_at,'%d/%m/%Y %H:%i')  AS 'วันที่ลงขาย'
        FROM books b
        LEFT JOIN publishers p ON (b.seller_type = 'publisher' AND b.seller_id = p.publisher_id)
        LEFT JOIN shops s ON (b.seller_type = 'shop' AND b.seller_id = s.shop_id)
        LEFT JOIN users su ON (b.seller_type = 'user' AND b.seller_id = su.user_id)
        ORDER BY b.stock_quantity ASC, b.book_id DESC
        LIMIT 10000
    ");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('สต็อกสินค้าทั้งระบบ');

    buildStyledWorksheet(
        $sheet,
        'รายงานรายการสินค้าและสต็อกคงเหลือทั้งระบบ (Platform Inventory Stock)',
        'ผู้จัดทำ: Super Admin  ·  สถานะปัจจุบัน  ·  วันที่ออกรายงาน: ' . date('d/m/Y H:i'),
        $rows,
        ['สต็อกคงเหลือ (เล่ม)']
    );

    sendXlsx($spreadsheet, "admin_stock_{$dateLabel}.xlsx");
}

// ─────────────────────────────────────────────────────────────────────────────
// 3. ส่งออกสรุปยอดขายและค่าธรรมเนียม GP ระบบ (Platform Revenue & Sales Summary)
// ─────────────────────────────────────────────────────────────────────────────
if ($type === 'summary') {
    $year = $selectedYear ?: (int) date('Y');

    // ส่วนที่ 1: สรุปภาพรวมรายเดือน
    $stmtMonthly = $pdo->prepare("
        SELECT
            yr                AS 'ปี',
            ELT(mo,'มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน',
                   'กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม') AS 'เดือน',
            order_count         AS 'จำนวนคำสั่งซื้อ',
            book_count          AS 'จำนวนเล่มที่ขาย (เล่ม)',
            gross_sales         AS 'ยอดขายรวมทั้งเว็บ (บาท)',
            platform_gp         AS 'ส่วนแบ่งค่าธรรมเนียม GP แพลตฟอร์ม (บาท)',
            seller_payout       AS 'ยอดเงินโอนร้านค้า/ผู้ขาย (บาท)'
        FROM (
            SELECT
                YEAR(o.paid_at)                                         yr,
                MONTH(o.paid_at)                                        mo,
                COUNT(DISTINCT o.order_id)                              order_count,
                SUM(oi.quantity)                                        book_count,
                ROUND(SUM(oi.quantity * oi.price_at_purchase), 2)      gross_sales,
                ROUND(SUM(oi.quantity * oi.price_at_purchase * CASE b.seller_type WHEN 'user' THEN 0.15 ELSE 0.10 END), 2) platform_gp,
                ROUND(SUM(oi.quantity * oi.price_at_purchase * CASE b.seller_type WHEN 'user' THEN 0.85 ELSE 0.90 END), 2) seller_payout
            FROM order_items oi
            JOIN orders o ON o.order_id = oi.order_id
            JOIN books  b ON b.book_id  = oi.book_id
            WHERE o.payment_status = 'paid'
              AND YEAR(o.paid_at) = ?
            GROUP BY YEAR(o.paid_at), MONTH(o.paid_at)
        ) sub
        ORDER BY mo ASC
    ");
    $stmtMonthly->execute([$year]);
    $monthlyRows = $stmtMonthly->fetchAll(PDO::FETCH_ASSOC);

    // ส่วนที่ 2: สรุปยอดขายแยกตามร้านค้า
    $stmtSellers = $pdo->prepare("
        SELECT
            CASE b.seller_type
                WHEN 'publisher' THEN 'สำนักพิมพ์'
                WHEN 'shop' THEN 'ร้านหนังสือมือสอง'
                ELSE 'ผู้ขายบุคคล'
            END AS 'ประเภทผู้ขาย',
            CASE b.seller_type 
                WHEN 'publisher' THEN COALESCE(p.company_name, '-')
                WHEN 'shop' THEN COALESCE(s.shop_name, '-')
                ELSE COALESCE(NULLIF(su.display_name,''), su.email, '-')
            END AS 'ชื่อร้านค้า / สำนักพิมพ์',
            COUNT(DISTINCT o.order_id)                                  AS 'จำนวนคำสั่งซื้อ',
            SUM(oi.quantity)                                            AS 'จำนวนเล่มที่ขายได้ (เล่ม)',
            ROUND(SUM(oi.quantity * oi.price_at_purchase), 2)          AS 'ยอดขายรวม (บาท)',
            ROUND(SUM(oi.quantity * oi.price_at_purchase * CASE b.seller_type WHEN 'user' THEN 0.15 ELSE 0.10 END), 2) AS 'ค่า GP ระบบ (บาท)',
            ROUND(SUM(oi.quantity * oi.price_at_purchase * CASE b.seller_type WHEN 'user' THEN 0.85 ELSE 0.90 END), 2) AS 'ยอดโอนร้านค้าสุทธิ (บาท)'
        FROM order_items oi
        JOIN orders o ON o.order_id = oi.order_id
        JOIN books  b ON b.book_id  = oi.book_id
        LEFT JOIN publishers p ON (b.seller_type = 'publisher' AND b.seller_id = p.publisher_id)
        LEFT JOIN shops s ON (b.seller_type = 'shop' AND b.seller_id = s.shop_id)
        LEFT JOIN users su ON (b.seller_type = 'user' AND b.seller_id = su.user_id)
        WHERE o.payment_status = 'paid'
          AND YEAR(o.paid_at) = ?
        GROUP BY b.seller_type, b.seller_id
        ORDER BY SUM(oi.quantity * oi.price_at_purchase) DESC
    ");
    $stmtSellers->execute([$year]);
    $sellerRows = $stmtSellers->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();

    // Sheet 1: รายเดือน
    $sheet1 = $spreadsheet->getActiveSheet();
    $sheet1->setTitle('สรุปรายได้รายเดือน');
    buildStyledWorksheet(
        $sheet1,
        "รายงานสรุปภาพรวมรายได้แพลตฟอร์ม ปี {$year}",
        'ผู้จัดทำ: Super Admin  ·  วันที่ออกรายงาน: ' . date('d/m/Y H:i'),
        $monthlyRows,
        [
            'จำนวนคำสั่งซื้อ',
            'จำนวนเล่มที่ขาย (เล่ม)',
            'ยอดขายรวมทั้งเว็บ (บาท)',
            'ส่วนแบ่งค่าธรรมเนียม GP แพลตฟอร์ม (บาท)',
            'ยอดเงินโอนร้านค้า/ผู้ขาย (บาท)'
        ]
    );

    // Sheet 2: แยกตามร้านค้า
    $sheet2 = $spreadsheet->createSheet();
    $sheet2->setTitle('รายได้แยกตามร้านค้า');
    buildStyledWorksheet(
        $sheet2,
        "สรุปยอดขายและค่า GP แยกตามร้านค้า ปี {$year}",
        'ผู้จัดทำ: Super Admin  ·  วันที่ออกรายงาน: ' . date('d/m/Y H:i'),
        $sellerRows,
        ['จำนวนคำสั่งซื้อ', 'จำนวนเล่มที่ขายได้ (เล่ม)', 'ยอดขายรวม (บาท)', 'ค่า GP ระบบ (บาท)', 'ยอดโอนร้านค้าสุทธิ (บาท)']
    );

    $spreadsheet->setActiveSheetIndex(0);
    sendXlsx($spreadsheet, "admin_revenue_summary_{$year}_{$dateLabel}.xlsx");
}

// ─────────────────────────────────────────────────────────────────────────────
// 4. ส่งออกอันดับร้านค้าและหนังสือขายดี (Leaderboard & Bestsellers Export)
// ─────────────────────────────────────────────────────────────────────────────
if ($type === 'leaderboard') {
    $orderWhere = 'YEAR(o.paid_at) = ?';
    $orderParams = [$selectedYear];
    if ($selectedMonth) {
        $orderWhere .= ' AND MONTH(o.paid_at) = ?';
        $orderParams[] = $selectedMonth;
    }

    // Top ร้านค้าขายดี
    $stmtTopSellers = $pdo->prepare("
        SELECT
            CASE b.seller_type
                WHEN 'publisher' THEN 'สำนักพิมพ์'
                WHEN 'shop' THEN 'ร้านหนังสือมือสอง'
                ELSE 'ผู้ขายบุคคล'
            END AS 'ประเภทผู้ขาย',
            CASE b.seller_type 
                WHEN 'publisher' THEN COALESCE(p.company_name, '-')
                WHEN 'shop' THEN COALESCE(s.shop_name, '-')
                ELSE COALESCE(NULLIF(su.display_name,''), su.email, '-')
            END AS 'ชื่อร้านค้า / สำนักพิมพ์',
            COUNT(DISTINCT o.order_id)                          AS 'จำนวนคำสั่งซื้อ',
            SUM(oi.quantity)                                    AS 'จำนวนเล่มที่ขาย (เล่ม)',
            ROUND(SUM(oi.price_at_purchase * oi.quantity), 2)  AS 'ยอดขายรวม (บาท)'
        FROM order_items oi
        JOIN orders o ON o.order_id = oi.order_id
        JOIN books b ON b.book_id = oi.book_id
        LEFT JOIN publishers p ON (b.seller_type = 'publisher' AND b.seller_id = p.publisher_id)
        LEFT JOIN shops s ON (b.seller_type = 'shop' AND b.seller_id = s.shop_id)
        LEFT JOIN users su ON (b.seller_type = 'user' AND b.seller_id = su.user_id)
        WHERE o.payment_status = 'paid' AND $orderWhere
        GROUP BY b.seller_type, b.seller_id
        ORDER BY SUM(oi.price_at_purchase * oi.quantity) DESC
        LIMIT 50
    ");
    $stmtTopSellers->execute($orderParams);
    $topSellersRows = $stmtTopSellers->fetchAll(PDO::FETCH_ASSOC);

    // ใส่ลำดับ
    foreach ($topSellersRows as $idx => &$ts) {
        $ts = array_merge(['อันดับ' => $idx + 1], $ts);
    }
    unset($ts);

    // Top หนังสือขายดี
    $stmtTopBooks = $pdo->prepare("
        SELECT
            b.title                                             AS 'ชื่อหนังสือ',
            b.author                                            AS 'ผู้แต่ง',
            CASE b.seller_type 
                WHEN 'publisher' THEN COALESCE(p.company_name, '-')
                WHEN 'shop' THEN COALESCE(s.shop_name, '-')
                ELSE COALESCE(NULLIF(su.display_name,''), su.email, '-')
            END                                                 AS 'ร้านค้า / สำนักพิมพ์',
            COALESCE(NULLIF(b.category,''), '-')                AS 'หมวดหมู่',
            SUM(oi.quantity)                                    AS 'จำนวนเล่มที่ขายได้ (เล่ม)',
            ROUND(SUM(oi.price_at_purchase * oi.quantity), 2)  AS 'ยอดขายรวม (บาท)'
        FROM order_items oi
        JOIN orders o ON o.order_id = oi.order_id
        JOIN books b ON b.book_id = oi.book_id
        LEFT JOIN publishers p ON (b.seller_type = 'publisher' AND b.seller_id = p.publisher_id)
        LEFT JOIN shops s ON (b.seller_type = 'shop' AND b.seller_id = s.shop_id)
        LEFT JOIN users su ON (b.seller_type = 'user' AND b.seller_id = su.user_id)
        WHERE o.payment_status = 'paid' AND $orderWhere
        GROUP BY b.book_id
        ORDER BY SUM(oi.price_at_purchase * oi.quantity) DESC
        LIMIT 50
    ");
    $stmtTopBooks->execute($orderParams);
    $topBooksRows = $stmtTopBooks->fetchAll(PDO::FETCH_ASSOC);

    foreach ($topBooksRows as $idx => &$tb) {
        $tb = array_merge(['อันดับ' => $idx + 1], $tb);
    }
    unset($tb);

    $spreadsheet = new Spreadsheet();

    // Sheet 1: Top ร้านค้า
    $sheet1 = $spreadsheet->getActiveSheet();
    $sheet1->setTitle('ร้านค้าขายดี Top 50');
    buildStyledWorksheet(
        $sheet1,
        "รายงานจัดอันดับร้านค้าและสำนักพิมพ์ขายดี ({$periodLabel})",
        'ผู้จัดทำ: Super Admin  ·  วันที่ออกรายงาน: ' . date('d/m/Y H:i'),
        $topSellersRows,
        ['จำนวนคำสั่งซื้อ', 'จำนวนเล่มที่ขาย (เล่ม)', 'ยอดขายรวม (บาท)']
    );

    // Sheet 2: Top หนังสือ
    $sheet2 = $spreadsheet->createSheet();
    $sheet2->setTitle('หนังสือขายดี Top 50');
    buildStyledWorksheet(
        $sheet2,
        "รายงานจัดอันดับหนังสือขายดี ({$periodLabel})",
        'ผู้จัดทำ: Super Admin  ·  วันที่ออกรายงาน: ' . date('d/m/Y H:i'),
        $topBooksRows,
        ['จำนวนเล่มที่ขายได้ (เล่ม)', 'ยอดขายรวม (บาท)']
    );

    $spreadsheet->setActiveSheetIndex(0);
    sendXlsx($spreadsheet, "admin_leaderboard_{$dateLabel}.xlsx");
}

// ─────────────────────────────────────────────────────────────────────────────
// 5. ส่งออกทะเบียนร้านค้าและสำนักพิมพ์ (Shops & Publishers Registry Export)
// ─────────────────────────────────────────────────────────────────────────────
if ($type === 'sellers') {
    $stmt = $pdo->prepare("
        SELECT 
            'ร้านค้ามือสอง'                                     AS 'ประเภท',
            s.shop_id                                           AS 'รหัสประจำตัว',
            s.shop_name                                         AS 'ชื่อร้านค้า / บริษัท',
            COALESCE(NULLIF(u.display_name,''), '-')            AS 'ชื่อผู้ติดต่อ / เจ้าของ',
            COALESCE(NULLIF(u.email,''), '-')                   AS 'อีเมล',
            COALESCE(NULLIF(s.return_contact_phone,''), '-')    AS 'เบอร์โทรศัพท์',
            COALESCE(NULLIF(s.bank_name,''), '-')               AS 'ธนาคาร',
            COALESCE(NULLIF(s.bank_account_number,''), '-')     AS 'เลขที่บัญชี',
            COALESCE(NULLIF(s.bank_account_name,''), '-')       AS 'ชื่อบัญชี',
            CASE s.status 
                WHEN 'approved' THEN 'อนุมัติแล้ว' 
                WHEN 'pending' THEN 'รอตรวจสอบ' 
                WHEN 'rejected' THEN 'ปฏิเสธ' 
                ELSE s.status 
            END                                                 AS 'สถานะ',
            DATE_FORMAT(s.created_at,'%d/%m/%Y %H:%i')          AS 'วันที่ลงทะเบียน'
        FROM shops s
        LEFT JOIN shop_staff ss ON ss.shop_id = s.shop_id
        LEFT JOIN users u ON u.user_id = ss.user_id

        UNION ALL

        SELECT 
            'สำนักพิมพ์'                                       AS 'ประเภท',
            p.publisher_id                                      AS 'รหัสประจำตัว',
            p.company_name                                      AS 'ชื่อร้านค้า / บริษัท',
            COALESCE(NULLIF(p.contact_name,''), '-')            AS 'ชื่อผู้ติดต่อ / เจ้าของ',
            COALESCE(NULLIF(p.contact_email,''), '-')           AS 'อีเมล',
            COALESCE(NULLIF(p.contact_phone,''), '-')           AS 'เบอร์โทรศัพท์',
            COALESCE(NULLIF(p.bank_name,''), '-')               AS 'ธนาคาร',
            COALESCE(NULLIF(p.bank_account_number,''), '-')     AS 'เลขที่บัญชี',
            COALESCE(NULLIF(p.bank_account_name,''), '-')       AS 'ชื่อบัญชี',
            CASE p.status 
                WHEN 'approved' THEN 'อนุมัติแล้ว' 
                WHEN 'pending' THEN 'รอตรวจสอบ' 
                WHEN 'rejected' THEN 'ปฏิเสธ' 
                ELSE p.status 
            END                                                 AS 'สถานะ',
            DATE_FORMAT(p.created_at,'%d/%m/%Y %H:%i')          AS 'วันที่ลงทะเบียน'
        FROM publishers p
        ORDER BY 11 DESC
    ");
    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('ทะเบียนร้านค้า');

    buildStyledWorksheet(
        $sheet,
        'ทะเบียนร้านค้าและสำนักพิมพ์บนแพลตฟอร์ม (Registered Merchants)',
        'ผู้จัดทำ: Super Admin  ·  สถานะปัจจุบัน  ·  วันที่ออกรายงาน: ' . date('d/m/Y H:i'),
        $rows
    );

    sendXlsx($spreadsheet, "admin_merchants_{$dateLabel}.xlsx");
}

// ─────────────────────────────────────────────────────────────────────────────
// 6. ส่งออกประวัติรายได้ค่าธรรมเนียม GP ระบบ (Platform GP Commission History)
// ─────────────────────────────────────────────────────────────────────────────
if ($type === 'gp_revenue' || $type === 'revenue') {
    $whereSql = "WHERE o.shipping_status = 'delivered' AND o.gp_amount > 0";
    $params = [];
    if ($selectedYear) {
        $whereSql .= ' AND YEAR(COALESCE(o.delivered_at, o.created_at)) = ?';
        $params[] = $selectedYear;
    }
    if ($selectedMonth) {
        $whereSql .= ' AND MONTH(COALESCE(o.delivered_at, o.created_at)) = ?';
        $params[] = $selectedMonth;
    }

    $stmt = $pdo->prepare("
        SELECT 
            o.order_number AS 'หมายเลขคำสั่งซื้อ',
            DATE_FORMAT(COALESCE(o.delivered_at, o.created_at), '%d/%m/%Y %H:%i') AS 'วันที่สำเร็จ',
            IF(o.order_number LIKE 'EXC-FEE-%', 
               (SELECT display_name FROM users WHERE user_id = o.user_id),
               (SELECT GROUP_CONCAT(DISTINCT COALESCE(s.shop_name, p.company_name, u.display_name) SEPARATOR ', ')
                FROM order_items oi
                JOIN books b ON b.book_id = oi.book_id
                LEFT JOIN shops s ON b.seller_type = 'shop' AND b.seller_id = s.shop_id
                LEFT JOIN publishers p ON b.seller_type = 'publisher' AND b.seller_id = p.publisher_id
                LEFT JOIN users u ON b.seller_type = 'user' AND b.seller_id = u.user_id
                WHERE oi.order_id = o.order_id)
            ) AS 'ร้านค้า / ผู้ขาย',
            CASE 
                WHEN o.order_number LIKE 'EXC-FEE-%' THEN 'ผู้ใช้ทั่วไป (P2P Exchange)'
                WHEN (SELECT MAX(b.seller_type) FROM order_items oi JOIN books b ON oi.book_id = b.book_id WHERE oi.order_id = o.order_id) = 'publisher' THEN 'สำนักพิมพ์พันธมิตร (Publisher)'
                WHEN (SELECT MAX(b.seller_type) FROM order_items oi JOIN books b ON oi.book_id = b.book_id WHERE oi.order_id = o.order_id) = 'shop' THEN 'ร้านค้าแนะนำ (Verified)'
                ELSE 'ผู้ใช้ทั่วไป'
            END AS 'ประเภทร้านค้า',
            COALESCE((SELECT GROUP_CONCAT(DISTINCT b.title SEPARATOR ', ')
             FROM order_items oi
             JOIN books b ON b.book_id = oi.book_id
             WHERE oi.order_id = o.order_id), '-') AS 'รายการสินค้า',
            COALESCE(o.subtotal, o.total_amount) AS 'ยอดรวมคำสั่งซื้อ (บาท)',
            CASE 
                WHEN (SELECT MAX(b.seller_type) FROM order_items oi JOIN books b ON oi.book_id = b.book_id WHERE oi.order_id = o.order_id) = 'user' THEN '15%'
                ELSE '10%'
            END AS 'อัตรา GP',
            o.gp_amount AS 'รายได้ระบบ (GP) (บาท)',
            COALESCE(o.net_payout, (COALESCE(o.subtotal, o.total_amount) - o.gp_amount)) AS 'ยอดโอนร้านค้าสุทธิ (บาท)',
            'เข้ากระเป๋าเงินแล้ว' AS 'สถานะ'
        FROM orders o
        $whereSql
        ORDER BY COALESCE(o.delivered_at, o.created_at) DESC
        LIMIT 10000
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('ประวัติรายได้ GP');

    buildStyledWorksheet(
        $sheet,
        'รายงานประวัติรายได้ค่าธรรมเนียม GP ระบบ (Platform GP Commission History)',
        "ผู้จัดทำ: Super Admin  ·  ช่วงเวลา: {$periodLabel}  ·  วันที่ออกรายงาน: " . date('d/m/Y H:i'),
        $rows,
        ['ยอดรวมคำสั่งซื้อ (บาท)', 'รายได้ระบบ (GP) (บาท)', 'ยอดโอนร้านค้าสุทธิ (บาท)']
    );

    sendXlsx($spreadsheet, "admin_gp_revenue_{$selectedYear}_{$dateLabel}.xlsx");
}

// ─────────────────────────────────────────────────────────────────────────────
// 7. ส่งออกประวัติการถอนเงินระบบ (System Withdrawals Log)
// ─────────────────────────────────────────────────────────────────────────────
if ($type === 'withdrawals' || $type === 'withdraw') {
    $stmt = $pdo->prepare("
        SELECT
            w.withdrawal_id AS 'รหัสรายการถอน',
            DATE_FORMAT(w.created_at, '%d/%m/%Y %H:%i') AS 'วันที่ทำรายการ',
            w.amount AS 'จำนวนเงินที่ถอน (บาท)',
            w.bank_account_info,
            'สำเร็จ' AS 'สถานะ'
        FROM system_withdrawals w
        ORDER BY w.created_at DESC
        LIMIT 5000
    ");
    $stmt->execute();
    $rawRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $rows = [];
    foreach ($rawRows as $r) {
        $bInfo = json_decode($r['bank_account_info'] ?? '', true) ?: [];
        $rows[] = [
            'รหัสรายการถอน' => '#' . str_pad($r['รหัสรายการถอน'], 6, '0', STR_PAD_LEFT),
            'วันที่ทำรายการ' => $r['วันที่ทำรายการ'],
            'ธนาคารปลายทาง' => $bInfo['bank_name'] ?? '-',
            'เลขที่บัญชี' => $bInfo['account_number'] ?? '-',
            'ชื่อบัญชี' => $bInfo['account_name'] ?? '-',
            'จำนวนเงินที่ถอน (บาท)' => (float) $r['จำนวนเงินที่ถอน (บาท)'],
            'สถานะ' => $r['สถานะ']
        ];
    }

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('ประวัติการถอนเงิน');

    buildStyledWorksheet(
        $sheet,
        'รายงานประวัติการถอนเงินของระบบ (System Withdrawals Statement)',
        'ผู้จัดทำ: Super Admin  ·  วันที่ออกรายงาน: ' . date('d/m/Y H:i'),
        $rows,
        ['จำนวนเงินที่ถอน (บาท)']
    );

    sendXlsx($spreadsheet, "admin_withdrawals_{$dateLabel}.xlsx");
}

// ─────────────────────────────────────────────────────────────────────────────
// 8. ส่งออก Statement สรุปภาพรวมรายได้และถอนเงินครบวงจร (Revenue Statement - Multi Sheets)
// ─────────────────────────────────────────────────────────────────────────────
if ($type === 'revenue_statement') {
    $year = $selectedYear ?: (int) date('Y');

    // Sheet 1: รายการคำสั่งซื้อที่คิดค่า GP
    $stmtGP = $pdo->prepare("
        SELECT 
            o.order_number AS 'หมายเลขคำสั่งซื้อ',
            DATE_FORMAT(COALESCE(o.delivered_at, o.created_at), '%d/%m/%Y %H:%i') AS 'วันที่สำเร็จ',
            IF(o.order_number LIKE 'EXC-FEE-%', 
               (SELECT display_name FROM users WHERE user_id = o.user_id),
               (SELECT GROUP_CONCAT(DISTINCT COALESCE(s.shop_name, p.company_name, u.display_name) SEPARATOR ', ')
                FROM order_items oi
                JOIN books b ON b.book_id = oi.book_id
                LEFT JOIN shops s ON b.seller_type = 'shop' AND b.seller_id = s.shop_id
                LEFT JOIN publishers p ON b.seller_type = 'publisher' AND b.seller_id = p.publisher_id
                LEFT JOIN users u ON b.seller_type = 'user' AND b.seller_id = u.user_id
                WHERE oi.order_id = o.order_id)
            ) AS 'ร้านค้า / ผู้ขาย',
            COALESCE(o.subtotal, o.total_amount) AS 'ยอดรวมคำสั่งซื้อ (บาท)',
            o.gp_amount AS 'รายได้ระบบ (GP) (บาท)',
            'เข้ากระเป๋าเงินแล้ว' AS 'สถานะ'
        FROM orders o
        WHERE o.shipping_status = 'delivered' AND o.gp_amount > 0
          AND YEAR(COALESCE(o.delivered_at, o.created_at)) = ?
        ORDER BY COALESCE(o.delivered_at, o.created_at) DESC
        LIMIT 5000
    ");
    $stmtGP->execute([$year]);
    $gpRows = $stmtGP->fetchAll(PDO::FETCH_ASSOC);

    // Sheet 2: ประวัติการถอนเงิน
    $stmtWith = $pdo->prepare("
        SELECT
            w.withdrawal_id AS 'รหัสรายการถอน',
            DATE_FORMAT(w.created_at, '%d/%m/%Y %H:%i') AS 'วันที่ทำรายการ',
            w.amount AS 'จำนวนเงินที่ถอน (บาท)',
            w.bank_account_info,
            'สำเร็จ' AS 'สถานะ'
        FROM system_withdrawals w
        WHERE YEAR(w.created_at) = ?
        ORDER BY w.created_at DESC
        LIMIT 5000
    ");
    $stmtWith->execute([$year]);
    $rawWith = $stmtWith->fetchAll(PDO::FETCH_ASSOC);
    $withRows = [];
    foreach ($rawWith as $r) {
        $bInfo = json_decode($r['bank_account_info'] ?? '', true) ?: [];
        $withRows[] = [
            'รหัสรายการถอน' => '#' . str_pad($r['รหัสรายการถอน'], 6, '0', STR_PAD_LEFT),
            'วันที่ทำรายการ' => $r['วันที่ทำรายการ'],
            'ธนาคารปลายทาง' => $bInfo['bank_name'] ?? '-',
            'เลขที่บัญชี' => $bInfo['account_number'] ?? '-',
            'ชื่อบัญชี' => $bInfo['account_name'] ?? '-',
            'จำนวนเงินที่ถอน (บาท)' => (float) $r['จำนวนเงินที่ถอน (บาท)'],
            'สถานะ' => $r['สถานะ']
        ];
    }

    $spreadsheet = new Spreadsheet();

    // Sheet 1
    $sheet1 = $spreadsheet->getActiveSheet();
    $sheet1->setTitle('รายได้ค่า GP');
    buildStyledWorksheet(
        $sheet1,
        "รายงานประวัติรายได้ค่าธรรมเนียม GP ปี {$year}",
        'ผู้จัดทำ: Super Admin  ·  วันที่ออกรายงาน: ' . date('d/m/Y H:i'),
        $gpRows,
        ['ยอดรวมคำสั่งซื้อ (บาท)', 'รายได้ระบบ (GP) (บาท)']
    );

    // Sheet 2
    $sheet2 = $spreadsheet->createSheet();
    $sheet2->setTitle('ประวัติการถอนเงิน');
    buildStyledWorksheet(
        $sheet2,
        "ประวัติการถอนเงินของระบบ ปี {$year}",
        'ผู้จัดทำ: Super Admin  ·  วันที่ออกรายงาน: ' . date('d/m/Y H:i'),
        $withRows,
        ['จำนวนเงินที่ถอน (บาท)']
    );

    $spreadsheet->setActiveSheetIndex(0);
    sendXlsx($spreadsheet, "admin_revenue_statement_{$year}_{$dateLabel}.xlsx");
}

http_response_code(400);
echo 'ประเภทการส่งออกไม่ถูกต้อง (Invalid export type)';
