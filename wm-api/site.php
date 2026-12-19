<?php
// Calculs propres au site du LRM&E (libellés, regroupements, chiffres).

function wm_site_migrate(): void {
    if (!kv_get('m:live1')) { kv_set('set:maquette', false); kv_set('m:live1', 1); } // site livré : pas de mode maquette
}
function lrme_split(string $n): array {
    $up = []; $lo = [];
    foreach (preg_split('/\s+/u', trim($n)) as $w) {
        if ($w === '') continue;
        if (preg_match('/\p{L}/u', $w) && mb_strtoupper($w, 'UTF-8') === $w) $up[] = $w; else $lo[] = $w;
    }
    return [implode(' ', $lo), implode(' ', $up)];
}
function lrme_ini(string $n): string {
    [$lo, $up] = lrme_split($n);
    $i = mb_strtoupper(mb_substr($lo, 0, 1, 'UTF-8') . mb_substr($up, 0, 1, 'UTF-8'), 'UTF-8');
    return $i !== '' ? $i : mb_strtoupper(mb_substr(trim($n), 0, 1, 'UTF-8'), 'UTF-8');
}
function wm_site_compute(array &$d): void {
    $grades = ['pr' => 'Professeur', 'mca' => 'Maître de conférences A', 'mcb' => 'Maître de conférences B', 'maa' => 'Maître assistant A', 'mab' => 'Maître assistant B',
               'dr' => 'Directeur de recherche', 'mra' => 'Maître de recherche A', 'mrb' => 'Maître de recherche B', 'cr' => 'Chargé de recherche', 'doc' => 'Doctorant'];
    $ord = ['pr' => 0, 'dr' => 0, 'mca' => 1, 'mra' => 1, 'mcb' => 2, 'mrb' => 3, 'cr' => 3, 'maa' => 4, 'mab' => 5, 'doc' => 6];
    $eq = [];
    foreach ($d['l']['equipes'] as $i => &$e) {
        $e['n'] = sprintf('%02d', $i + 1);
        $e['label'] = 'Équipe ' . $e['n'];
        [$e['resp_prenom'], $e['resp_nom']] = lrme_split((string)($e['responsable'] ?? ''));
        $e['perm'] = []; $e['docs'] = [];
        $eq[$e['id']] = &$e;
    }
    unset($e);
    $nd = 0;
    foreach ($d['l']['membres'] as &$m) {
        $nom = (string)($m['nom'] ?? ''); $g = (string)($m['grade'] ?? '');
        $doc = ($m['statut'] ?? '') === 'doctorant' || $g === 'doc';
        if ($doc) $nd++;
        [$m['prenom'], $m['nomfam']] = lrme_split($nom);
        $m['initiales'] = lrme_ini($nom);
        $m['kind'] = $doc ? 'doc' : 'perm';
        $m['grade_label'] = ($grades[$g] ?? '') . ($doc && $g !== 'doc' && isset($grades[$g]) ? ', en thèse' : '');
        if ($m['grade_label'] === '') $m['grade_label'] = 'Doctorant';
        $m['_o'] = [$doc ? 1 : 0, $ord[$g] ?? 6, $nom];
        $t = $eq[$m['equipe'] ?? ''] ?? null;
        $m['equipe_n'] = $t['n'] ?? '';
        $m['equipe_label'] = $t['label'] ?? '';
        $chef = $t && trim((string)$t['responsable']) !== '' && mb_strtolower(trim((string)$t['responsable'])) === mb_strtolower(trim($nom));
        $m['role_dot'] = $chef ? ' · responsable d’équipe' : '';
        $m['role_label'] = ($m['role'] ?? '') !== '' ? $m['role'] : ($chef ? 'Responsable d’équipe' : '');
        $etab = trim((string)($m['etablissement'] ?? ''));
        $m['ext'] = in_array(mb_strtolower($etab), ['', 'université de boumerdès', 'u. boumerdès', 'umbb'], true) ? '' : $etab;
        $m['depuis_label'] = trim((string)($m['depuis'] ?? '')) !== '' ? 'Inscrit·e depuis ' . $m['depuis'] : 'Doctorant·e';
        $m['encadrant_label'] = trim((string)($m['encadrant'] ?? '')) !== '' ? 'Encadrant : ' . $m['encadrant'] : '';
        $m['q'] = mb_strtolower($nom . ' ' . ($m['nom_ar'] ?? ''));
        if ($t) { if ($doc) $eq[$m['equipe']]['docs'][] = $m; else $eq[$m['equipe']]['perm'][] = $m; }
    }
    unset($m);
    foreach ($eq as $id => $_) {
        $np = count($eq[$id]['perm']); $ndq = count($eq[$id]['docs']);
        $eq[$id]['meta'] = (trim((string)$eq[$id]['responsable']) !== '' ? 'Resp. ' . $eq[$id]['responsable'] . ' · ' : '') . ($np + $ndq) . ' membres' . ($ndq ? ' · ' . $ndq . ' doctorants' : '');
    }
    usort($d['l']['membres'], fn($a, $b) => $a['_o'] <=> $b['_o']);

    $cnt = ['Professeurs' => 0, 'Maîtres de conférences' => 0, 'Maîtres assistants' => 0, 'Maîtres de recherche' => 0, 'Doctorants' => 0];
    $grp = ['pr' => 'Professeurs', 'mca' => 'Maîtres de conférences', 'mcb' => 'Maîtres de conférences', 'maa' => 'Maîtres assistants', 'mab' => 'Maîtres assistants',
            'dr' => 'Maîtres de recherche', 'mra' => 'Maîtres de recherche', 'mrb' => 'Maîtres de recherche', 'cr' => 'Maîtres de recherche'];
    foreach ($d['l']['membres'] as $m) { if ($m['kind'] === 'doc') $cnt['Doctorants']++; elseif (isset($grp[$m['grade'] ?? ''])) $cnt[$grp[$m['grade']]]++; }
    $max = max(1, max($cnt)); $eff = [];
    foreach ($cnt as $l => $n) if ($n) $eff[] = ['label' => $l, 'n' => $n, 'pct' => (int)round($n * 100 / $max)];
    $d['l']['effectifs'] = $eff;

    $types = ['article' => 'Article de revue', 'communication' => 'Communication', 'these' => 'Thèse soutenue', 'ouvrage' => 'Ouvrage / chapitre', 'brevet' => 'Brevet'];
    $by = [];
    foreach ($d['l']['publications'] as &$p) {
        $p['type_label'] = $types[$p['type'] ?? ''] ?? 'Publication';
        $p['equipe_label'] = $eq[$p['equipe'] ?? '']['label'] ?? '';
        $by[(string)($p['annee'] ?? '')][] = $p;
    }
    unset($p);
    krsort($by, SORT_NUMERIC);
    $d['l']['pub_annees'] = [];
    foreach ($by as $y => $its) $d['l']['pub_annees'][] = ['annee' => $y !== '' ? $y : 'Sans date', 'items' => $its];

    $pt = ['prfu' => 'PRFU', 'pnr' => 'PNR', 'international' => 'Coopération internationale', 'sectoriel' => 'Projet sectoriel', 'these' => 'Recherche-formation', 'autre' => 'Projet'];
    foreach ($d['l']['projets'] as &$p) {
        $p['type_label'] = ($pt[$p['type'] ?? ''] ?? 'Projet') . (trim((string)($p['code'] ?? '')) !== '' ? ' · ' . $p['code'] : '');
        $t = $eq[$p['equipe'] ?? ''] ?? null;
        $p['equipe_label'] = $t ? $t['label'] . ' — ' . ($t['titre_court'] ?? '') : '';
    }
    unset($p);

    $d['c']['stats'] = ['equipes' => count($d['l']['equipes']), 'membres' => count($d['l']['membres']), 'doctorants' => $nd,
                        'publications' => count($d['l']['publications']), 'projets' => count($d['l']['projets'])];
    foreach ($d['l']['membres'] as &$m) unset($m['_o']);
}
