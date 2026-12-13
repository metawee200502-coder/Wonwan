<?php
require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=utf-8');

$type = $_GET['type'] ?? 'books';

// พิกัดของผู้ใช้ทั่วไป (ไม่ใช่ร้านค้า) มักเป็นที่อยู่บ้าน: ปัดเป็นทศนิยม 2 ตำแหน่ง (ประมาณ 1 กม.)
// พอสำหรับค้นหาหนังสือใกล้ตัว โดยไม่เปิดเผยตำแหน่งบ้านที่แน่นอน
function mapDataBlurPersonal(array $rows, string $typeKey): array {
    foreach ($rows as &$row) {
        if (($row[$typeKey] ?? '') === 'user') {
            $row['latitude'] = number_format(round((float)$row['latitude'], 2), 2, '.', '');
            $row['longitude'] = number_format(round((float)$row['longitude'], 2), 2, '.', '');
        }
    }
    unset($row);
    return $rows;
}

try {
    if ($type === 'shops') {
        // ดึงพิกัดผู้ใช้และร้านค้าแบบไม่ซ้ำ (หนึ่งผู้ใช้/ร้านค้า = หนึ่งพิกัด)
        $stmt = $pdo->query("
            SELECT 
                id, 
                MAX(name) as name, 
                MAX(profile_image) as profile_image, 
                MAX(latitude) as latitude, 
                MAX(longitude) as longitude, 
                MAX(followers_count) as followers_count, 
                partner_type 
            FROM (
                SELECT 
                    user_id as id, 
                    COALESCE(NULLIF(display_name, ''), 'ผู้ใช้วนวรรณ') as name, 
                    profile_image, 
                    latitude, 
                    longitude, 
                    followers_count, 
                    'user' as partner_type
                FROM users 
                WHERE latitude IS NOT NULL AND longitude IS NOT NULL
                  AND (EXISTS (SELECT 1 FROM books ub WHERE ub.seller_type = 'user' AND ub.seller_id = users.user_id AND ub.status = 'available')
                       OR EXISTS (SELECT 1 FROM exchanges ue WHERE ue.owner_id = users.user_id AND ue.status = 'open'))
                
                UNION
                
                SELECT 
                    shop_id as id, 
                    shop_name as name, 
                    profile_image, 
                    latitude, 
                    longitude, 
                    followers_count, 
                    'shop' as partner_type
                FROM shops 
                WHERE status = 'approved' AND latitude IS NOT NULL AND longitude IS NOT NULL
                
                UNION

                -- ดึงพิกัดเพิ่มเติมจากหนังสือที่ผู้ใช้/ร้านค้าเคยลงขาย กรณีไม่ได้ตั้งค่าพิกัดโปรไฟล์
                SELECT 
                    b.seller_id as id,
                    COALESCE(NULLIF(u.display_name, ''), 'ผู้ใช้วนวรรณ') as name,
                    u.profile_image,
                    b.seller_lat as latitude,
                    b.seller_lng as longitude,
                    u.followers_count,
                    'user' as partner_type
                FROM books b
                JOIN users u ON b.seller_type = 'user' AND b.seller_id = u.user_id
                WHERE b.seller_lat IS NOT NULL AND b.seller_lng IS NOT NULL AND u.latitude IS NULL

                UNION

                SELECT 
                    b.seller_id as id,
                    s.shop_name as name,
                    s.profile_image,
                    b.seller_lat as latitude,
                    b.seller_lng as longitude,
                    s.followers_count,
                    'shop' as partner_type
                FROM books b
                JOIN shops s ON b.seller_type = 'shop' AND b.seller_id = s.shop_id
                WHERE s.status = 'approved' AND b.seller_lat IS NOT NULL AND b.seller_lng IS NOT NULL AND s.latitude IS NULL
            ) as all_locations
            GROUP BY partner_type, id
        ");
        $results = mapDataBlurPersonal($stmt->fetchAll(PDO::FETCH_ASSOC), 'partner_type');
        echo json_encode(['status' => 'success', 'data' => $results]);
    } else {
        // ดึงพิกัดหนังสือ
        $stmt = $pdo->query("
            SELECT 
                b.book_id, 
                b.title, 
                b.price, 
                b.image_cover, 
                b.seller_lat as latitude, 
                b.seller_lng as longitude, 
                b.seller_type, 
                b.seller_id,
                b.condition_level,
                CASE 
                    WHEN b.seller_type = 'user' THEN COALESCE(NULLIF(u.display_name, ''), 'ผู้ใช้วนวรรณ')
                    WHEN b.seller_type = 'shop' THEN s.shop_name
                    ELSE 'ไม่ทราบชื่อ'
                END as seller_name
            FROM books b
            LEFT JOIN users u ON b.seller_type = 'user' AND b.seller_id = u.user_id
            LEFT JOIN shops s ON b.seller_type = 'shop' AND b.seller_id = s.shop_id
            WHERE b.status = 'available' AND b.seller_lat IS NOT NULL AND b.seller_lng IS NOT NULL
        ");
        $results = mapDataBlurPersonal($stmt->fetchAll(PDO::FETCH_ASSOC), 'seller_type');
        
        // เราควรทำ group หนังสือที่พิกัดเดียวกันหรือเปล่า? (สำหรับ prototype เอาแบบง่ายๆ ก่อน Leaflet มี Spiderfy ถ้าพิกัดทับกัน)
        echo json_encode(['status' => 'success', 'data' => $results]);
    }
} catch (Exception $e) {
    http_response_code(500);
    error_log('[map_data] ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'โหลดข้อมูลแผนที่ไม่สำเร็จ']);
}
