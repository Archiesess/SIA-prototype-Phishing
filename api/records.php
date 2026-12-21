<?php
declare(strict_types=1);

// Table and column identifiers come only from these endpoint definitions.
function records(string $table): void {
    allow('GET','POST','PUT','DELETE');
    $user = instructor();
    $method = $_SERVER['REQUEST_METHOD'];
    if ($method === 'GET') {
        $params = [];
        $where = '';
        if ($table === 'members') {
            $search = '%' . field($_GET, 'search', 254, false) . '%';
            $org = field($_GET, 'organization', 180, false);
            $where = " WHERE (full_name LIKE ? OR email LIKE ? OR department LIKE ?) AND (?='' OR organization=?)";
            $params = [$search,$search,$search,$org,$org];
        }
        $rows = query("SELECT * FROM $table$where ORDER BY id DESC", $params)->fetchAll();
        foreach ($rows as &$row) {
            if ($table === 'campaigns') {
                $row['url'] = rtrim(settings()['base_url'], '/') . '/Confirm/confirm.html?campaign=' . $row['id'];
            }
            if ($table === 'templates') $row['red_flags_json'] = json_decode($row['red_flags_json'], true);
        }
        respond(['items' => $rows]);
    }

    $data = input();
    if ($method !== 'POST') {
        $id = positiveId($data['id'] ?? $_GET['id'] ?? null);
        db()->beginTransaction();
        if (!query("SELECT id FROM $table WHERE id=? FOR UPDATE", [$id])->fetch()) fail('Record no longer exists.', 404);
        if ($method === 'DELETE') {
            query("DELETE FROM $table WHERE id=?", [$id]);
            db()->commit();
            respond(['message' => 'Record deleted.']);
        }
    }
    $organization = field($data, 'organization', 180);
    $allowedOrganizations = ['IbITS','Microsoft','AWS','GDG','CISCO','AsCII','ARK'];
    if ($table === 'campaigns') {
        $organizations = array_values(array_unique(array_map('trim', explode(',', $organization))));
        if (!$organizations || array_diff($organizations, $allowedOrganizations)) fail('Choose only an approved organization.');
        $organization = implode(', ', $organizations);
    } elseif (!in_array($organization, $allowedOrganizations, true)) {
        fail('Choose one of the approved organizations.');
    }
    $values = ['organization' => $organization];
    if ($table === 'campaigns') {
        $values['title'] = field($data, 'title', 150);
        $values['scenario_type'] = field($data, 'scenario_type', 100);
        $values['status'] = $data['status'] ?? 'draft';
        if (!in_array($values['status'], ['draft','active','archived'], true)) fail('Choose a valid status.');
        $template = $data['template_id'] ?? '';
        $values['template_id'] = $template === '' ? null : positiveId($template);
        if ($method === 'POST') $values['created_by'] = $user['id'];
    } elseif ($table === 'templates') {
        $values['name'] = field($data, 'name', 150);
        $values['subject'] = field($data, 'subject', 255);
        $values['body_preview'] = field($data, 'body_preview', 8000);
        $flags = $data['red_flags_json'] ?? [];
        if (!is_array($flags) || count($flags) > 30) fail('Use up to 30 warning signs.');
        foreach ($flags as $flag) {
            if (!is_string($flag) || !trim($flag) || mb_strlen($flag) > 300) fail('Use 1–300 characters per warning sign.');
        }
        $values['red_flags_json'] = json_encode(array_values($flags), JSON_UNESCAPED_UNICODE);
    } else {
        $values['full_name'] = field($data, 'full_name', 150);
        $values['department'] = field($data, 'department', 150, false);
        $values['email'] = field($data, 'email', 254);
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) fail('Enter a valid email address.');
    }
    $assignments = implode('=?, ', array_keys($values)) . '=?';
    if ($method === 'POST') {
        query("INSERT INTO $table SET $assignments", array_values($values));
        $id = (int) db()->lastInsertId();
    } else {
        query("UPDATE $table SET $assignments WHERE id=?", [...array_values($values), $id]);
        db()->commit();
    }
    respond(['id' => $id, 'message' => 'Record saved.'], $method === 'POST' ? 201 : 200);
}



