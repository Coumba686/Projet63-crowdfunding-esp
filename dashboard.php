<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

$pdo = Database::getConnection();

// KPI generaux
$totalDossiers   = $pdo->query('SELECT COUNT(*) FROM dossiers')->fetchColumn();
$dossiersOuverts = $pdo->query("SELECT COUNT(*) FROM dossiers WHERE statut IN ('ouvert','en_cours')")->fetchColumn();
$audiencesAVenir = $pdo->query("SELECT COUNT(*) FROM audiences WHERE date_audience >= NOW() AND statut = 'prevue'")->fetchColumn();
$provisionTotale = $pdo->query('SELECT COALESCE(SUM(provision_litige),0) FROM dossiers WHERE statut NOT IN ("clos","archive")')->fetchColumn();

// Repartition des dossiers par statut (pour graphique)
$parStatut = $pdo->query("SELECT statut, COUNT(*) as nb FROM dossiers GROUP BY statut")->fetchAll();

// Repartition par type de procedure
$parType = $pdo->query("SELECT type_procedure, COUNT(*) as nb FROM dossiers GROUP BY type_procedure")->fetchAll();

// Prochaines audiences
$prochainesAudiences = $pdo->query(
    "SELECT a.*, d.reference, d.titre FROM audiences a
     JOIN dossiers d ON d.id = a.dossier_id
     WHERE a.date_audience >= NOW() AND a.statut = 'prevue'
     ORDER BY a.date_audience ASC LIMIT 5"
)->fetchAll();

// Delais de recours proches (alertes)
$delaisProches = $pdo->query(
    "SELECT ap.*, d.reference, d.titre FROM actes_procedure ap
     JOIN dossiers d ON d.id = ap.dossier_id
     WHERE ap.date_limite_recours IS NOT NULL
       AND ap.date_limite_recours >= CURDATE()
       AND ap.date_limite_recours <= DATE_ADD(CURDATE(), INTERVAL 15 DAY)
     ORDER BY ap.date_limite_recours ASC"
)->fetchAll();

$pageTitle = 'Tableau de bord';
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card card-kpi p-3">
            <small class="text-muted text-uppercase">Dossiers totaux</small>
            <div class="kpi-value"><?= (int) $totalDossiers ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-kpi p-3">
            <small class="text-muted text-uppercase">Dossiers actifs</small>
            <div class="kpi-value"><?= (int) $dossiersOuverts ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-kpi p-3">
            <small class="text-muted text-uppercase">Audiences a venir</small>
            <div class="kpi-value"><?= (int) $audiencesAVenir ?></div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card card-kpi p-3">
            <small class="text-muted text-uppercase">Provisions en cours</small>
            <div class="kpi-value" style="font-size:1.3rem;"><?= format_fcfa((float) $provisionTotale) ?></div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card p-3">
            <h6>Repartition des dossiers par statut</h6>
            <canvas id="chartStatut" height="180"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-3">
            <h6>Repartition par type de procedure</h6>
            <canvas id="chartType" height="180"></canvas>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card p-3">
            <h6><i class="bi bi-calendar-event"></i> Prochaines audiences</h6>
            <?php if (empty($prochainesAudiences)): ?>
                <p class="text-muted small mb-0">Aucune audience programmee.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($prochainesAudiences as $aud): ?>
                        <li class="list-group-item px-0">
                            <strong><?= e(date('d/m/Y H:i', strtotime($aud['date_audience']))) ?></strong>
                            - <?= e($aud['reference']) ?> : <?= e($aud['titre']) ?>
                            <br><small class="text-muted"><?= e($aud['juridiction']) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-3">
            <h6><i class="bi bi-exclamation-triangle text-warning"></i> Delais de recours sous 15 jours</h6>
            <?php if (empty($delaisProches)): ?>
                <p class="text-muted small mb-0">Aucun delai critique en cours.</p>
            <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($delaisProches as $d): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <span><?= e($d['reference']) ?> - <?= e(ucfirst($d['type_acte'])) ?></span>
                            <span class="badge bg-danger"><?= format_date($d['date_limite_recours']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.4/chart.umd.min.js"></script>
<script>
new Chart(document.getElementById('chartStatut'), {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_map(fn($r) => ucfirst(str_replace('_', ' ', $r['statut'])), $parStatut)) ?>,
        datasets: [{
            data: <?= json_encode(array_map(fn($r) => (int) $r['nb'], $parStatut)) ?>,
            backgroundColor: ['#2b8a3e', '#1971c2', '#e8590c', '#9c36b5', '#495057', '#868e96']
        }]
    },
    options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
});

new Chart(document.getElementById('chartType'), {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_map(fn($r) => ucfirst($r['type_procedure']), $parType)) ?>,
        datasets: [{
            label: 'Nombre de dossiers',
            data: <?= json_encode(array_map(fn($r) => (int) $r['nb'], $parType)) ?>,
            backgroundColor: '#1a2942'
        }]
    },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
