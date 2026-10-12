<?php
// Gather system metrics
$dept_count = $conn->query("SELECT COUNT(*) as c FROM department_list WHERE status = 1")->fetch_assoc()['c'] ?? 0;
$course_count = $conn->query("SELECT COUNT(*) as c FROM course_list WHERE status = 1")->fetch_assoc()['c'] ?? 0;
$fac_verified = $conn->query("SELECT COUNT(*) as c FROM facilitator_list WHERE status = 1")->fetch_assoc()['c'] ?? 0;
$fac_pending = $conn->query("SELECT COUNT(*) as c FROM facilitator_list WHERE status = 0")->fetch_assoc()['c'] ?? 0;
$arch_released = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE status = 1 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;
$arch_pending = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE status = 0 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;
$arch_retired = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE status = 2 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;
$arch_trash = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE delete_flag = 1")->fetch_assoc()['c'] ?? 0;
$req_pending = $conn->query("SELECT COUNT(*) as c FROM request_archive_changes WHERE status = 'pending'")->fetch_assoc()['c'] ?? 0;

// Data for Course Distribution Chart
$courses_dist = $conn->query("SELECT c.name, COUNT(a.id) as count 
    FROM course_list c 
    LEFT JOIN archive_list a ON c.id = a.course_id AND a.status = 1 AND COALESCE(a.delete_flag, 0) = 0 
    WHERE c.status = 1 
    GROUP BY c.id 
    ORDER BY count DESC LIMIT 8");
$chart_labels = [];
$chart_data = [];
while ($cd = $courses_dist->fetch_assoc()) {
    $chart_labels[] = $cd['name'];
    $chart_data[] = intval($cd['count']);
}

// Data for Annual Submissions
$year_dist = $conn->query("SELECT year, COUNT(id) as count FROM archive_list WHERE status = 1 AND COALESCE(delete_flag, 0) = 0 GROUP BY year ORDER BY year ASC");
$year_labels = [];
$year_data = [];
while ($yd = $year_dist->fetch_assoc()) {
    $year_labels[] = 'Class ' . $yd['year'];
    $year_data[] = intval($yd['count']);
}
?>

<div class="space-y-8">
  
  <!-- Header -->
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-slate-200">
    <div>
      <h1 class="text-2xl font-black text-slate-900 tracking-tight">Executive Dashboard</h1>
      <p class="text-xs text-slate-500 mt-1">Clarendon College Academic Repository &bull; Institutional Health Metrics</p>
    </div>
    <div class="flex items-center gap-2">
      <a href="<?php echo base_url ?>admin/?page=archives" class="px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs shadow-sm transition-colors">
        Review Submissions
      </a>
      <a href="<?php echo base_url ?>admin/?page=facilitator" class="px-3.5 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs shadow-sm transition-colors">
        Facilitators Queue
      </a>
    </div>
  </div>

  <!-- Metric Counter Cards -->
  <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
    
    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Released Works</span>
        <span class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center text-sm"><i class="fa fa-book-bookmark"></i></span>
      </div>
      <div class="text-2xl font-black text-slate-900 mt-2"><?php echo number_format($arch_released) ?></div>
      <span class="text-[11px] text-emerald-600 font-semibold mt-1 block">Active in catalog</span>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pending Review</span>
        <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center text-sm"><i class="fa fa-hourglass-half"></i></span>
      </div>
      <div class="text-2xl font-black text-slate-900 mt-2"><?php echo number_format($arch_pending) ?></div>
      <a href="<?php echo base_url ?>admin/?page=archives" class="text-[11px] text-amber-600 font-bold hover:underline mt-1 block">Awaiting evaluation &rarr;</a>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Change Requests</span>
        <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center text-sm"><i class="fa fa-code-pull-request"></i></span>
      </div>
      <div class="text-2xl font-black text-slate-900 mt-2"><?php echo number_format($req_pending) ?></div>
      <a href="<?php echo base_url ?>admin/?page=request_archive" class="text-[11px] text-rose-600 font-bold hover:underline mt-1 block">Action required &rarr;</a>
    </div>

    <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Facilitators</span>
        <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center text-sm"><i class="fa fa-chalkboard-user"></i></span>
      </div>
      <div class="text-2xl font-black text-slate-900 mt-2"><?php echo number_format($fac_verified) ?></div>
      <span class="text-[11px] text-slate-500 font-semibold mt-1 block"><?php echo $fac_pending ?> pending verification</span>
    </div>

  </div>

  <!-- Secondary Counter Strip -->
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-2xl bg-slate-100 border border-slate-200/80 text-xs">
    <div>
      <span class="text-slate-500 block">Academic Departments:</span>
      <strong class="text-slate-900 text-sm"><?php echo $dept_count ?> Active</strong>
    </div>
    <div>
      <span class="text-slate-500 block">Degree Programs:</span>
      <strong class="text-slate-900 text-sm"><?php echo $course_count ?> Curricula</strong>
    </div>
    <div>
      <span class="text-slate-500 block">Historical Archive (5+ Years):</span>
      <strong class="text-slate-900 text-sm"><?php echo $arch_retired ?> Retired</strong>
    </div>
    <div>
      <span class="text-slate-500 block">Trash Bin Retention:</span>
      <a href="<?php echo base_url ?>admin/?page=trash" class="text-sm font-bold <?php echo $arch_trash > 0 ? 'text-rose-600 hover:underline' : 'text-emerald-700' ?>">
        <?php echo $arch_trash > 0 ? "{$arch_trash} in Trash &rarr;" : "Clean (0 in Trash)" ?>
      </a>
    </div>
  </div>

  <!-- Interactive Analytics Charts Grid -->
  <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    
    <!-- Chart 1: Researches by Degree Program -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
        <div>
          <h3 class="text-sm font-bold text-slate-900">Archives by Degree Program</h3>
          <span class="text-[11px] text-slate-400">Research concentration across courses</span>
        </div>
      </div>
      <div class="h-64 relative flex items-center justify-center">
        <canvas id="courseChart"></canvas>
      </div>
    </div>

    <!-- Chart 2: Annual Volume Distribution -->
    <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-sm">
      <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-4">
        <div>
          <h3 class="text-sm font-bold text-slate-900">Annual Submission Volumes</h3>
          <span class="text-[11px] text-slate-400">Academic cohort publication trends</span>
        </div>
      </div>
      <div class="h-64 relative flex items-center justify-center">
        <canvas id="yearChart"></canvas>
      </div>
    </div>

  </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  // Course distribution chart
  const ctxCourse = document.getElementById('courseChart')?.getContext('2d');
  if (ctxCourse) {
    new Chart(ctxCourse, {
      type: 'doughnut',
      data: {
        labels: <?php echo json_encode($chart_labels) ?>,
        datasets: [{
          data: <?php echo json_encode($chart_data) ?>,
          backgroundColor: [
            '#1d65e5', '#3284f2', '#6366f1', '#8b5cf6', 
            '#10b981', '#f59e0b', '#06b6d4', '#64748b'
          ],
          borderWidth: 2,
          borderColor: '#ffffff'
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { position: 'right', labels: { boxWidth: 12, font: { size: 10 } } }
        }
      }
    });
  }

  // Annual trend chart
  const ctxYear = document.getElementById('yearChart')?.getContext('2d');
  if (ctxYear) {
    new Chart(ctxYear, {
      type: 'bar',
      data: {
        labels: <?php echo json_encode($year_labels) ?>,
        datasets: [{
          label: 'Published Researches',
          data: <?php echo json_encode($year_data) ?>,
          backgroundColor: '#1d65e5',
          borderRadius: 8
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: { display: false }
        },
        scales: {
          y: { beginAtZero: true, grid: { color: '#f1f5f9' }, ticks: { precision: 0 } },
          x: { grid: { display: false } }
        }
      }
    });
  }
});
</script>
