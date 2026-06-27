<?php
// ── Fetch all service providers from DB ─────────────────────────
$shops  = [];
$result = $conn->query("SELECT id, user_id, business_name, operating_hours, physical_address, listing_bio FROM garages");

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $name_lower = strtolower($row['business_name']);

        if (strpos($name_lower, 'towing') !== false) {
            $category = 'Towing';
        } elseif (strpos($name_lower, 'repair') !== false || strpos($name_lower, 'body') !== false) {
            $category = 'Repair Shop';
        } else {
            $category = 'Mechanic';
        }

        $offset = ($row['id'] % 10) * 0.003;

        $shops[] = [
            'id'      => (int)$row['id'],
            'name'    => $row['business_name'],
            'hours'   => $row['operating_hours'] ?: 'Not specified',
            'address' => $row['physical_address'] ?: 'No address provided',
            'bio'     => $row['listing_bio']      ?: 'No description yet.',
            'cat'     => $category,
            'lat'     => 10.3157 + $offset,
            'lng'     => 123.8854 - $offset,
            'rate'    => ($category === 'Towing') ? '₱1,200 flat' : '₱350/hr est.',
            'rating'  => number_format(4.5 + (($row['id'] % 5) * 0.1), 1),
            'reviews' => ($row['id'] * 3) + 5,
        ];
    }
}