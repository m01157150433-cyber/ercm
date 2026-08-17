<?php
require_once __DIR__ . '/config.php';
if (!is_logged_in()) { redirect('login.php'); }



// Get real data from database
$stats = [];

// Total Users
$result = $mysqli->query('SELECT COUNT(*) as total FROM users');
if ($result) {
    $stats['total_users'] = $result->fetch_assoc()['total'];
    $result->free();
}

// Total Teaching Records
$result = $mysqli->query('SELECT COUNT(*) as total FROM teaching_records');
if ($result) {
    $stats['total_teaching_records'] = $result->fetch_assoc()['total'];
    $result->free();
}

// Total Teachers
$result = $mysqli->query('SELECT COUNT(*) as teachers FROM users WHERE role = "teacher"');
if ($result) {
    $stats['total_teachers'] = $result->fetch_assoc()['teachers'];
    $result->free();
}

// Recent Teaching Records (last 10 records)
$recent_records = [];
$result = $mysqli->query('
    SELECT tr.id, tr.teaching_date, tr.start_time, tr.end_time, tr.topic, 
           c.class_name, s.subject_name, ch.chapter_title
    FROM teaching_records tr
    LEFT JOIN classes c ON tr.class_id = c.id
    LEFT JOIN subjects s ON tr.subject_id = s.id
    LEFT JOIN chapters ch ON tr.chapter_id = ch.id
    ORDER BY tr.teaching_date DESC, tr.start_time DESC
    LIMIT 10
');
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_records[] = $row;
    }
    $result->free();
}


$pageTitle = t('dashboard');
include __DIR__ . '/header.php';
?>

<!-- Dashboard Content -->
<div class="dashboard-content">
  <div class="welcome-section">
    <h1><?php echo t('dashboard_welcome'); ?>, <?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?>! 👋</h1>
    <p class="welcome-subtitle"><?php echo t('dashboard_description'); ?></p>

  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon">👥</div>
      <div class="stat-content">
        <h3><?php echo $stats['total_users'] ?? 0; ?></h3>
        <p><?php echo t('total_users'); ?></p>
      </div>
    </div>
    
    <div class="stat-card">
      <div class="stat-icon">📚</div>
      <div class="stat-content">
        <h3><?php echo $stats['total_teaching_records'] ?? 0; ?></h3>
        <p><?php echo t('total_teaching_records'); ?></p>
      </div>
    </div>
    
    <div class="stat-card">
      <div class="stat-icon">👨‍🏫</div>
      <div class="stat-content">
        <h3><?php echo $stats['total_teachers'] ?? 0; ?></h3>
        <p><?php echo t('total_teachers'); ?></p>
      </div>
    </div>
    
  </div>

  <!-- Recent Teaching Records Section -->
  <div class="recent-records-section">
    <h2>📖 <?php echo t('recent_teaching_records'); ?></h2>
    <?php if (empty($recent_records)): ?>
      <div class="empty-state">
        <p>📚 <?php echo t('no_teaching_records_found'); ?></p>
        <p><?php echo t('start_adding_records'); ?></p>
      </div>
    <?php else: ?>
      <div class="records-grid">
        <?php foreach ($recent_records as $record): ?>
          <div class="record-card">
            <div class="record-header">
              <h3><?php echo htmlspecialchars($record['topic']); ?></h3>
              <span class="record-date"><?php echo date('Y-m-d', strtotime($record['teaching_date'])); ?></span>
            </div>
            <div class="record-details">
              <div class="record-info">
                <span class="info-label">🏫 <?php echo t('class'); ?>:</span>
                <span class="info-value"><?php echo htmlspecialchars($record['class_name']); ?></span>
              </div>
              <div class="record-info">
                <span class="info-label">📚 <?php echo t('subject'); ?>:</span>
                <span class="info-value"><?php echo htmlspecialchars($record['subject_name']); ?></span>
              </div>
              <div class="record-info">
                <span class="info-label">📖 <?php echo t('chapter'); ?>:</span>
                <span class="info-value"><?php echo htmlspecialchars($record['chapter_title']); ?></span>
              </div>
              <div class="record-info">
                <span class="info-label">⏰ <?php echo t('time'); ?>:</span>
                <span class="info-value"><?php echo date('H:i', strtotime($record['start_time'])); ?> - <?php echo date('H:i', strtotime($record['end_time'])); ?></span>
              </div>
            </div>
            <div class="record-actions">
              <a href="view_teaching_record.php?id=<?php echo $record['id']; ?>" class="btn btn-sm"><?php echo t('view_details'); ?></a>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

</div>

<?php
// Include footer
include __DIR__ . '/footer.php';
?>


