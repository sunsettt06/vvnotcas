<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!function_exists('wrap_label')) {
    function wrap_label($text, $max_len = 20) {
        return wordwrap($text, $max_len, "\n", false);
    }
}

if (!function_exists('extract_fallback_keywords')) {
    function extract_fallback_keywords($title) {
        $clean = preg_replace('/[^\w\s-]/u', '', html_entity_decode($title));
        $words = preg_split('/\s+/', $clean);
        $stop_words = [
            'a','an','the','in','on','at','for','to','of','by','with','from','and','or','nor',
            'is','are','was','were','be','been','being','have','has','had','do','does','did',
            'this','that','these','those','selected','midst','encountered','challenges','study'
        ];
        $filtered = [];
        foreach ($words as $w) {
            $w_low = strtolower(trim($w));
            if (strlen($w_low) > 3 && !in_array($w_low, $stop_words)) {
                $filtered[] = ucfirst($w_low);
            }
        }
        return array_slice(array_unique($filtered), 0, 4);
    }
}

if (!function_exists('build_citations')) {
    function build_citations($archive) {
        $title = html_entity_decode($archive['title']);
        $year = $archive['year'] ?: date('Y');
        $raw_authors = html_entity_decode($archive['members'] ?? '');
        $author_list = array_filter(array_map('trim', explode(',', $raw_authors)));
        
        // APA 7th
        $apa_authors = [];
        foreach ($author_list as $auth) {
            $parts = preg_split('/\s+/', $auth);
            if (count($parts) > 1) {
                $last = array_pop($parts);
                $initials = '';
                foreach ($parts as $p) {
                    $initials .= mb_substr($p, 0, 1) . '. ';
                }
                $apa_authors[] = $last . ', ' . trim($initials);
            } else {
                $apa_authors[] = $auth;
            }
        }
        $apa_str = implode(', & ', $apa_authors);
        if (empty($apa_str)) $apa_str = 'Clarendon College Researchers';
        $apa = "{$apa_str} ({$year}). {$title} [Unpublished capstone/thesis]. Clarendon College.";
        
        // MLA 9th
        $mla_str = !empty($author_list) ? implode(', and ', $author_list) : 'Clarendon College Researchers';
        $mla = "{$mla_str}. \"{$title}.\" Clarendon College Academic Repository, {$year}.";
        
        // Chicago 17th
        $chicago_str = !empty($author_list) ? implode(', and ', $author_list) : 'Clarendon College Researchers';
        $chicago = "{$chicago_str}. \"{$title}.\" Undergraduate thesis, Clarendon College, {$year}.";
        
        // IEEE
        $ieee_authors = [];
        foreach ($author_list as $auth) {
            $parts = preg_split('/\s+/', $auth);
            if (count($parts) > 1) {
                $last = array_pop($parts);
                $initials = '';
                foreach ($parts as $p) {
                    $initials .= mb_substr($p, 0, 1) . '. ';
                }
                $ieee_authors[] = trim($initials) . ' ' . $last;
            } else {
                $ieee_authors[] = $auth;
            }
        }
        $ieee_str = implode(' and ', $ieee_authors);
        if (empty($ieee_str)) $ieee_str = 'C. C. Researchers';
        $ieee = "{$ieee_str}, \"{$title},\" Bachelor's thesis, Clarendon College, Roxas, Oriental Mindoro, {$year}.";

        return [
            'apa' => $apa,
            'mla' => $mla,
            'chicago' => $chicago,
            'ieee' => $ieee
        ];
    }
}

$action = isset($_GET['action']) ? trim($_GET['action']) : 'graph';

// ACTION 1: AUTOCOMPLETE / SUGGEST POSSIBLE RESULTS
if ($action === 'suggest') {
    $term = isset($_GET['term']) ? trim($_GET['term']) : '';
    if (mb_strlen($term) < 1) {
        echo json_encode(['status' => 'success', 'matching_keywords' => [], 'matching_studies' => []]);
        exit;
    }

    $term_esc = $conn->real_escape_string($term);

    // 1. Matching Keywords & counts
    $kw_qry = $conn->query("SELECT keywords, title FROM archive_list WHERE status = 1 AND COALESCE(delete_flag, 0) = 0 AND (keywords LIKE '%{$term_esc}%' OR title LIKE '%{$term_esc}%') LIMIT 40");
    $matched_kws = [];
    while ($kr = $kw_qry->fetch_assoc()) {
        if (!empty($kr['keywords'])) {
            $tokens = explode(',', html_entity_decode($kr['keywords']));
            foreach ($tokens as $t) {
                $t = trim($t);
                if ($t !== '' && mb_stripos($t, $term) !== false) {
                    $matched_kws[$t] = ($matched_kws[$t] ?? 0) + 1;
                }
            }
        } else {
            $fallback = extract_fallback_keywords($kr['title']);
            foreach ($fallback as $fb) {
                if (mb_stripos($fb, $term) !== false) {
                    $matched_kws[$fb] = ($matched_kws[$fb] ?? 0) + 1;
                }
            }
        }
    }
    arsort($matched_kws);
    $formatted_kws = [];
    foreach (array_slice($matched_kws, 0, 6, true) as $k => $c) {
        $formatted_kws[] = ['keyword' => $k, 'count' => $c];
    }

    // 2. Matching Studies (Top 5)
    $st_qry = $conn->query("SELECT a.id, a.archive_code, a.title, a.year, a.members, a.keywords, c.name as course_name 
        FROM archive_list a 
        LEFT JOIN course_list c ON a.course_id = c.id 
        WHERE a.status = 1 AND COALESCE(a.delete_flag, 0) = 0 AND (
            a.title LIKE '%{$term_esc}%' OR 
            a.archive_code LIKE '%{$term_esc}%' OR 
            a.keywords LIKE '%{$term_esc}%' OR
            a.members LIKE '%{$term_esc}%'
        ) 
        ORDER BY a.year DESC, a.click_counter DESC 
        LIMIT 6");

    $formatted_studies = [];
    while ($sr = $st_qry->fetch_assoc()) {
        $authors_raw = html_entity_decode($sr['members'] ?? '');
        $authors_arr = array_filter(array_map('trim', explode(',', $authors_raw)));
        $formatted_studies[] = [
            'id' => $sr['id'],
            'archive_code' => $sr['archive_code'],
            'title' => $sr['title'],
            'year' => $sr['year'],
            'course_name' => $sr['course_name'] ?: 'Academic Study',
            'authors' => $authors_arr,
            'keywords' => array_filter(array_map('trim', explode(',', html_entity_decode($sr['keywords'] ?? ''))))
        ];
    }

    echo json_encode([
        'status' => 'success',
        'term' => $term,
        'matching_keywords' => $formatted_kws,
        'matching_studies' => $formatted_studies
    ]);
    exit;
}

// ACTION 2: GET FULL STUDY DETAILS (FOR QUICK VIEW MODAL)
if ($action === 'get_study') {
    $study_id = isset($_GET['id']) && is_numeric($_GET['id']) ? intval($_GET['id']) : 0;
    if ($study_id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid study ID']);
        exit;
    }

    $stmt = $conn->prepare("SELECT a.*, 
        c.name AS course_name, 
        c.description AS course_desc,
        d.id AS department_id,
        d.name AS department_name,
        CONCAT(f.firstname, ' ', COALESCE(f.middlename,''), ' ', f.lastname) AS facilitator_name
        FROM archive_list a 
        LEFT JOIN course_list c ON a.course_id = c.id 
        LEFT JOIN department_list d ON c.department_id = d.id 
        LEFT JOIN facilitator_list f ON a.facilitator_id = f.id 
        WHERE a.id = ? AND a.status = 1 AND COALESCE(a.delete_flag, 0) = 0");
    $stmt->bind_param("i", $study_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Study not found']);
        exit;
    }

    $study = $res->fetch_assoc();
    $stmt->close();

    $abstract_clean = strip_tags(html_entity_decode($study['abstract'] ?? ''));
    $authors_raw = html_entity_decode($study['members'] ?? '');
    $authors_arr = array_filter(array_map('trim', explode(',', $authors_raw)));
    $keywords_raw = html_entity_decode($study['keywords'] ?? '');
    $keywords_arr = array_filter(array_map('trim', explode(',', $keywords_raw)));
    if (empty($keywords_arr)) {
        $keywords_arr = extract_fallback_keywords($study['title']);
    }

    $pdf_path = !empty($study['document_path']) ? explode('?', $study['document_path'])[0] : '';
    $has_pdf = !empty($pdf_path) && is_file(base_app . $pdf_path);

    $citations = build_citations($study);

    echo json_encode([
        'status' => 'success',
        'study' => [
            'id' => $study['id'],
            'archive_code' => $study['archive_code'],
            'title' => $study['title'],
            'year' => $study['year'],
            'abstract' => $abstract_clean,
            'abstract_html' => html_entity_decode($study['abstract'] ?? ''),
            'course_name' => $study['course_name'],
            'course_desc' => $study['course_desc'],
            'department_name' => $study['department_name'],
            'facilitator_name' => trim($study['facilitator_name']),
            'authors' => $authors_arr,
            'keywords' => $keywords_arr,
            'click_counter' => $study['click_counter'],
            'has_pdf' => $has_pdf,
            'pdf_url' => $has_pdf ? base_url . $pdf_path : null,
            'citations' => $citations
        ]
    ]);
    exit;
}

// ACTION 3: GRAPH GENERATION (DEFAULT)
$kw = isset($_GET['kw']) ? trim($_GET['kw']) : 'Technology';
if ($kw === '') {
    $kw = 'Technology';
}

$course_id = isset($_GET['course_id']) && is_numeric($_GET['course_id']) ? intval($_GET['course_id']) : 0;
$dept_id = isset($_GET['dept_id']) && is_numeric($_GET['dept_id']) ? intval($_GET['dept_id']) : 0;
$year_filter = isset($_GET['year']) && is_numeric($_GET['year']) ? intval($_GET['year']) : 0;

$where_clauses = ["a.status = 1", "COALESCE(a.delete_flag, 0) = 0"];

$kw_esc = $conn->real_escape_string($kw);
$where_clauses[] = "(
    a.keywords LIKE '%{$kw_esc}%' OR
    a.title LIKE '%{$kw_esc}%' OR
    a.abstract LIKE '%{$kw_esc}%'
)";

if ($course_id > 0) {
    $where_clauses[] = "a.course_id = '{$course_id}'";
}
if ($dept_id > 0) {
    $where_clauses[] = "c.department_id = '{$dept_id}'";
}
if ($year_filter > 0) {
    $where_clauses[] = "a.year = '{$year_filter}'";
}

$where_sql = implode(" AND ", $where_clauses);

$query = "SELECT a.id, a.archive_code, a.title, a.abstract, a.members, a.keywords, a.year, a.click_counter,
          c.id AS course_id, c.name AS course_name, c.description AS course_desc,
          d.id AS dept_id, d.name AS dept_name
          FROM archive_list a
          LEFT JOIN course_list c ON a.course_id = c.id
          LEFT JOIN department_list d ON c.department_id = d.id
          WHERE {$where_sql}
          ORDER BY a.year DESC, a.click_counter DESC
          LIMIT 30";

$res = $conn->query($query);
$studies = [];
$co_keywords = [];
$courses_seen = [];

while ($row = $res->fetch_assoc()) {
    $abstract_clean = strip_tags(html_entity_decode($row['abstract'] ?? ''));
    $abstract_preview = mb_substr($abstract_clean, 0, 240) . (mb_strlen($abstract_clean) > 240 ? '...' : '');

    $kw_array = [];
    if (!empty($row['keywords'])) {
        $raw_kws = explode(',', html_entity_decode($row['keywords']));
        foreach ($raw_kws as $k) {
            $k = trim($k);
            if ($k !== '') {
                $kw_array[] = $k;
                $k_lower = mb_strtolower($k);
                if ($k_lower !== mb_strtolower($kw)) {
                    $co_keywords[$k] = ($co_keywords[$k] ?? 0) + 1;
                }
            }
        }
    } else {
        // Fallback keywords derived from title
        $fallback = extract_fallback_keywords($row['title']);
        foreach ($fallback as $fb) {
            $kw_array[] = $fb;
            $fb_lower = mb_strtolower($fb);
            if ($fb_lower !== mb_strtolower($kw)) {
                $co_keywords[$fb] = ($co_keywords[$fb] ?? 0) + 1;
            }
        }
    }

    $authors_array = [];
    if (!empty($row['members'])) {
        $raw_auth = explode(',', html_entity_decode($row['members']));
        foreach ($raw_auth as $author) {
            $author = trim($author);
            if ($author !== '') {
                $authors_array[] = $author;
            }
        }
    }

    $row['abstract_clean'] = $abstract_clean;
    $row['abstract_preview'] = $abstract_preview;
    $row['keywords_array'] = $kw_array;
    $row['authors_array'] = $authors_array;
    $studies[] = $row;

    if (!empty($row['course_name'])) {
        $courses_seen[$row['course_name']] = ($courses_seen[$row['course_name']] ?? 0) + 1;
    }
}

// Build Graph Nodes & Edges
$nodes = [];
$edges = [];
$node_id_set = [];

// Prepare summary study objects for embedding inside keyword nodes
$all_studies_summary = array_map(function($s) {
    return [
        'id' => $s['id'],
        'title' => $s['title'],
        'year' => $s['year'],
        'course_name' => $s['course_name'],
        'authors' => $s['authors_array'],
        'abstract_preview' => $s['abstract_preview']
    ];
}, $studies);

// 1. Root Node (Searched Keyword)
$root_id = 'root_' . md5($kw);
$nodes[] = [
    'id' => $root_id,
    'label' => wrap_label(ucwords($kw), 18),
    'type' => 'root',
    'title' => "Central Topic: " . htmlspecialchars($kw) . " (" . count($studies) . " matching studies)",
    'shape' => 'box',
    'shapeProperties' => ['borderRadius' => 28],
    'margin' => ['top' => 14, 'bottom' => 14, 'left' => 24, 'right' => 24],
    'color' => [
        'background' => '#1e1b4b', // deep navy indigo (Operations Management style)
        'border' => '#312e81',
        'highlight' => [
            'background' => '#312e81',
            'border' => '#4338ca'
        ],
        'hover' => [
            'background' => '#2e1065',
            'border' => '#6d28d9'
        ]
    ],
    'font' => [
        'color' => '#ffffff',
        'size' => 15,
        'bold' => true,
        'face' => 'Plus Jakarta Sans, sans-serif'
    ],
    'shadow' => ['enabled' => true, 'color' => 'rgba(30, 27, 75, 0.4)', 'size' => 12, 'x' => 0, 'y' => 4],
    'data' => [
        'type' => 'root',
        'keyword' => $kw,
        'matches_count' => count($studies),
        'connected_studies' => $all_studies_summary
    ]
];
$node_id_set[$root_id] = true;

// 2. Co-occurring Concept / Sub-Keyword Nodes (Top 6-8 most frequent)
arsort($co_keywords);
$top_co_kws = array_slice($co_keywords, 0, 8, true);

$relation_verbs = ['includes', 'supports', 'features', 'evaluates with', 'relates to', 'applies', 'utilizes'];
$verb_idx = 0;

$kw_to_node_id = [];

foreach ($top_co_kws as $co_kw => $count) {
    $co_id = 'kw_' . md5($co_kw);
    $kw_to_node_id[mb_strtolower($co_kw)] = $co_id;

    // Filter which studies belong to this specific co-keyword
    $studies_for_this_kw = [];
    foreach ($studies as $s) {
        $has_kw = false;
        foreach ($s['keywords_array'] as $k_item) {
            if (mb_strtolower(trim($k_item)) === mb_strtolower($co_kw)) {
                $has_kw = true;
                break;
            }
        }
        if (!$has_kw && mb_stripos($s['title'], $co_kw) !== false) {
            $has_kw = true;
        }
        if ($has_kw) {
            $studies_for_this_kw[] = [
                'id' => $s['id'],
                'title' => $s['title'],
                'year' => $s['year'],
                'course_name' => $s['course_name'],
                'authors' => $s['authors_array'],
                'abstract_preview' => $s['abstract_preview']
            ];
        }
    }

    $nodes[] = [
        'id' => $co_id,
        'label' => wrap_label($co_kw, 16),
        'type' => 'subtopic',
        'title' => "Related Theme: " . htmlspecialchars($co_kw) . " (" . count($studies_for_this_kw) . " connected studies)",
        'shape' => 'box',
        'shapeProperties' => ['borderRadius' => 22],
        'margin' => ['top' => 10, 'bottom' => 10, 'left' => 16, 'right' => 16],
        'color' => [
            'background' => '#3b50c4', // vibrant royal blue/indigo matching user image
            'border' => '#2b3ca3',
            'highlight' => [
                'background' => '#2535a3',
                'border' => '#1e2985'
            ],
            'hover' => [
                'background' => '#2a3eb5',
                'border' => '#1e2985'
            ]
        ],
        'font' => [
            'color' => '#ffffff',
            'size' => 13,
            'bold' => true,
            'face' => 'Plus Jakarta Sans, sans-serif'
        ],
        'shadow' => ['enabled' => true, 'color' => 'rgba(59, 80, 196, 0.25)', 'size' => 8, 'x' => 0, 'y' => 3],
        'data' => [
            'type' => 'subtopic',
            'keyword' => $co_kw,
            'count' => count($studies_for_this_kw),
            'connected_studies' => $studies_for_this_kw
        ]
    ];
    $node_id_set[$co_id] = true;

    // Edge from Root to this Subtopic
    $verb = $relation_verbs[$verb_idx % count($relation_verbs)];
    $verb_idx++;

    $edges[] = [
        'id' => 'edge_' . $root_id . '_' . $co_id,
        'from' => $root_id,
        'to' => $co_id,
        'label' => $verb,
        'arrows' => ['to' => ['enabled' => true, 'scaleFactor' => 0.8]],
        'smooth' => ['type' => 'curvedCW', 'roundness' => 0.15],
        'color' => ['color' => '#94a3b8', 'highlight' => '#3b50c4', 'hover' => '#64748b'],
        'font' => ['color' => '#64748b', 'size' => 11, 'face' => 'Plus Jakarta Sans, sans-serif', 'background' => '#f8fafc', 'strokeWidth' => 0]
    ];
}

// 3. Connect Studies (Second tier)
$study_verbs = ['implemented in', 'applied in', 'system study', 'developed for', 'evaluated in', 'researched in'];
$s_idx = 0;

foreach ($studies as $study) {
    $study_id = 'study_' . $study['id'];
    
    // Shorten title for node display
    $short_title = $study['title'];
    if (mb_strlen($short_title) > 34) {
        $short_title = mb_substr($short_title, 0, 32) . '...';
    }

    $nodes[] = [
        'id' => $study_id,
        'label' => wrap_label($short_title, 18),
        'type' => 'study',
        'title' => "Study: " . htmlspecialchars($study['title']) . " ({$study['year']})",
        'shape' => 'box',
        'shapeProperties' => ['borderRadius' => 20],
        'margin' => ['top' => 9, 'bottom' => 9, 'left' => 15, 'right' => 15],
        'color' => [
            'background' => '#5c67f2', // periwinkle/indigo matching secondary nodes in image
            'border' => '#4338ca',
            'highlight' => [
                'background' => '#4338ca',
                'border' => '#3730a3'
            ],
            'hover' => [
                'background' => '#4f46e5',
                'border' => '#3730a3'
            ]
        ],
        'font' => [
            'color' => '#ffffff',
            'size' => 12,
            'bold' => true,
            'face' => 'Plus Jakarta Sans, sans-serif'
        ],
        'shadow' => ['enabled' => true, 'color' => 'rgba(92, 103, 242, 0.25)', 'size' => 7, 'x' => 0, 'y' => 2],
        'data' => [
            'type' => 'study',
            'id' => $study['id'],
            'archive_code' => $study['archive_code'],
            'title' => $study['title'],
            'year' => $study['year'],
            'course_name' => $study['course_name'],
            'course_id' => $study['course_id'],
            'department_name' => $study['dept_name'],
            'abstract' => $study['abstract_clean'],
            'abstract_preview' => $study['abstract_preview'],
            'authors' => $study['authors_array'],
            'keywords' => $study['keywords_array'],
            'views' => $study['click_counter']
        ]
    ];
    $node_id_set[$study_id] = true;

    // Connect study to matching co-topic or directly to root
    $connected_to_sub = false;
    foreach ($study['keywords_array'] as $k_item) {
        $k_clean = mb_strtolower(trim($k_item));
        if (isset($kw_to_node_id[$k_clean])) {
            $target_sub_id = $kw_to_node_id[$k_clean];
            $s_verb = $study_verbs[$s_idx % count($study_verbs)];
            $s_idx++;

            $edges[] = [
                'id' => 'edge_' . $target_sub_id . '_' . $study_id,
                'from' => $target_sub_id,
                'to' => $study_id,
                'label' => $s_verb,
                'arrows' => ['to' => ['enabled' => true, 'scaleFactor' => 0.7]],
                'smooth' => ['type' => 'curvedCW', 'roundness' => 0.15],
                'color' => ['color' => '#cbd5e1', 'highlight' => '#5c67f2', 'hover' => '#94a3b8'],
                'font' => ['color' => '#64748b', 'size' => 10, 'face' => 'Plus Jakarta Sans, sans-serif', 'background' => '#f8fafc', 'strokeWidth' => 0]
            ];
            $connected_to_sub = true;
            break;
        }
    }

    // If not connected to any subtopic, connect directly to root
    if (!$connected_to_sub) {
        $edges[] = [
            'id' => 'edge_' . $root_id . '_' . $study_id,
            'from' => $root_id,
            'to' => $study_id,
            'label' => 'explored in',
            'arrows' => ['to' => ['enabled' => true, 'scaleFactor' => 0.7]],
            'smooth' => ['type' => 'curvedCW', 'roundness' => 0.15],
            'color' => ['color' => '#cbd5e1', 'highlight' => '#5c67f2', 'hover' => '#94a3b8'],
            'font' => ['color' => '#64748b', 'size' => 10, 'face' => 'Plus Jakarta Sans, sans-serif', 'background' => '#f8fafc', 'strokeWidth' => 0]
        ];
    }

    // 4. Connect Study to Course Node (e.g. BSIS, BSBA - OM)
    if (!empty($study['course_name'])) {
        $course_node_id = 'course_' . md5($study['course_name']);
        if (!isset($node_id_set[$course_node_id])) {
            // Find all studies in this course
            $studies_in_course = [];
            foreach ($studies as $sc) {
                if ($sc['course_name'] === $study['course_name']) {
                    $studies_in_course[] = [
                        'id' => $sc['id'],
                        'title' => $sc['title'],
                        'year' => $sc['year'],
                        'course_name' => $sc['course_name'],
                        'authors' => $sc['authors_array'],
                        'abstract_preview' => $sc['abstract_preview']
                    ];
                }
            }

            $nodes[] = [
                'id' => $course_node_id,
                'label' => wrap_label($study['course_name'], 12),
                'type' => 'course',
                'title' => "Degree: " . htmlspecialchars($study['course_name']) . " (" . count($studies_in_course) . " studies)",
                'shape' => 'box',
                'shapeProperties' => ['borderRadius' => 18],
                'margin' => ['top' => 6, 'bottom' => 6, 'left' => 12, 'right' => 12],
                'color' => [
                    'background' => '#818cf8', // pastel periwinkle matching user image lower nodes
                    'border' => '#6366f1',
                    'highlight' => [
                        'background' => '#6366f1',
                        'border' => '#4f46e5'
                    ],
                    'hover' => [
                        'background' => '#6366f1',
                        'border' => '#4f46e5'
                    ]
                ],
                'font' => [
                    'color' => '#ffffff',
                    'size' => 11,
                    'bold' => true,
                    'face' => 'Plus Jakarta Sans, sans-serif'
                ],
                'shadow' => ['enabled' => true, 'color' => 'rgba(129, 140, 248, 0.2)', 'size' => 5, 'x' => 0, 'y' => 2],
                'data' => [
                    'type' => 'course',
                    'course_name' => $study['course_name'],
                    'course_id' => $study['course_id'],
                    'connected_studies' => $studies_in_course
                ]
            ];
            $node_id_set[$course_node_id] = true;
        }

        $edges[] = [
            'id' => 'edge_' . $study_id . '_' . $course_node_id,
            'from' => $study_id,
            'to' => $course_node_id,
            'label' => 'under degree',
            'arrows' => ['to' => ['enabled' => true, 'scaleFactor' => 0.6]],
            'smooth' => ['type' => 'curvedCW', 'roundness' => 0.12],
            'color' => ['color' => '#e2e8f0', 'highlight' => '#818cf8', 'hover' => '#cbd5e1'],
            'font' => ['color' => '#94a3b8', 'size' => 9, 'face' => 'Plus Jakarta Sans, sans-serif', 'background' => '#f8fafc', 'strokeWidth' => 0]
        ];
    }
}

// Fetch popular all-time keywords for pills
$all_kw_query = $conn->query("SELECT keywords, title FROM archive_list WHERE status = 1 AND COALESCE(delete_flag, 0) = 0");
$all_kws_counts = [];
while ($ak = $all_kw_query->fetch_assoc()) {
    if (!empty($ak['keywords'])) {
        $tokens = explode(',', html_entity_decode($ak['keywords']));
        foreach ($tokens as $t) {
            $t = trim($t);
            if ($t !== '') {
                $all_kws_counts[$t] = ($all_kws_counts[$t] ?? 0) + 1;
            }
        }
    } else {
        $fb_tokens = extract_fallback_keywords($ak['title']);
        foreach ($fb_tokens as $t) {
            $all_kws_counts[$t] = ($all_kws_counts[$t] ?? 0) + 1;
        }
    }
}
arsort($all_kws_counts);
$popular_keywords = array_slice(array_keys($all_kws_counts), 0, 15);

echo json_encode([
    'status' => 'success',
    'keyword' => $kw,
    'summary' => [
        'total_studies' => count($studies),
        'total_keywords' => count($top_co_kws) + 1,
        'total_programs' => count($courses_seen)
    ],
    'graph' => [
        'nodes' => $nodes,
        'edges' => $edges
    ],
    'studies' => $studies,
    'popular_keywords' => $popular_keywords,
    'related_keywords' => array_keys($top_co_kws)
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
