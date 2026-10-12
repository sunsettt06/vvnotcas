<?php
$fac_id = $_settings->userdata('id');

$rel_count = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE facilitator_id = '{$fac_id}' AND status = 1")->fetch_assoc()['c'] ?? 0;
$pen_count = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE facilitator_id = '{$fac_id}' AND status = 0")->fetch_assoc()['c'] ?? 0;
$arc_count = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE facilitator_id = '{$fac_id}' AND status = 2")->fetch_assoc()['c'] ?? 0;
$view_sum = $conn->query("SELECT SUM(click_counter) as c FROM archive_list WHERE facilitator_id = '{$fac_id}'")->fetch_assoc()['c'] ?? 0;

// Leaderboard: Top 5 most viewed
$leaderboard = $conn->query("SELECT a.*, c.name as course_name 
    FROM archive_list a 
    LEFT JOIN course_list c ON a.course_id = c.id 
    WHERE a.facilitator_id = '{$fac_id}' 
    ORDER BY a.click_counter DESC, a.date_created DESC 
    LIMIT 5");

// Recent 5 submissions
$recent_subs = $conn->query("SELECT a.*, c.name as course_name 
    FROM archive_list a 
    LEFT JOIN course_list c ON a.course_id = c.id 
    WHERE a.facilitator_id = '{$fac_id}' 
    ORDER BY a.date_created DESC 
    LIMIT 5");

$rev_count = $conn->query("SELECT COUNT(*) as c FROM archive_list WHERE facilitator_id = '{$fac_id}' AND status = 0 AND resubmit_status = 2 AND COALESCE(delete_flag, 0) = 0")->fetch_assoc()['c'] ?? 0;
?>

<!-- Welcome Banner -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Adviser Dashboard</h1>
    <p class="text-xs text-slate-500 mt-1">
      Welcome back, <?php echo htmlspecialchars($_settings->userdata('firstname')) ?>. Manage your capstone and thesis submissions.
    </p>
  </div>
  <a href="<?php echo base_url ?>facilitator/?page=submit-archive" 
     class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs shadow-md transition-all self-start sm:self-auto">
    <i class="fa fa-plus text-xs"></i> Submit New Research
  </a>
</div>

<?php if ($rev_count > 0): ?>
  <!-- Needs Revision Callout Banner -->
  <div class="mb-8 p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
    <div class="flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg flex-shrink-0">
        <i class="fa fa-rotate-left"></i>
      </div>
      <div>
        <div class="text-xs font-bold uppercase tracking-wider text-amber-800">Action Required: Research Returned for Revision</div>
        <div class="text-xs text-amber-900 font-medium mt-0.5">
          You have <strong><?php echo $rev_count ?></strong> research study<?php echo $rev_count > 1 ? 'ies' : '' ?> returned by evaluators with revision remarks.
        </div>
      </div>
    </div>
    <a href="<?php echo base_url ?>facilitator/?page=my_archives&tab=revision" 
       class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-amber-600 hover:bg-amber-700 text-white font-bold text-xs shadow-xs transition-all whitespace-nowrap self-start sm:self-auto">
      <span>View & Revise</span>
      <i class="fa fa-arrow-right text-[10px]"></i>
    </a>
  </div>
<?php endif; ?>

<!-- Stat Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 mb-8">
  
  <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Released Works</span>
      <span class="text-2xl font-black text-slate-900 mt-1 block"><?php echo number_format($rel_count) ?></span>
      <span class="text-[11px] text-emerald-600 font-semibold mt-1 inline-flex items-center gap-1">
        <i class="fa fa-circle-check text-[10px]"></i> Live in catalog
      </span>
    </div>
    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
      <i class="fa fa-circle-check"></i>
    </div>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Pending Review</span>
      <span class="text-2xl font-black text-slate-900 mt-1 block"><?php echo number_format($pen_count) ?></span>
      <span class="text-[11px] text-amber-600 font-semibold mt-1 inline-flex items-center gap-1">
        <i class="fa fa-hourglass-half text-[10px]"></i> Awaiting admin
      </span>
    </div>
    <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl">
      <i class="fa fa-hourglass-half"></i>
    </div>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Historical Archive</span>
      <span class="text-2xl font-black text-slate-900 mt-1 block"><?php echo number_format($arc_count) ?></span>
      <span class="text-[11px] text-slate-500 font-semibold mt-1 inline-flex items-center gap-1">
        <i class="fa fa-clock-rotate-left text-[10px]"></i> Over 5 years
      </span>
    </div>
    <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center text-xl">
      <i class="fa fa-box-archive"></i>
    </div>
  </div>

  <div class="bg-white rounded-2xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
    <div>
      <span class="text-xs font-semibold text-slate-400 uppercase tracking-wider block">Total Readership</span>
      <span class="text-2xl font-black text-slate-900 mt-1 block"><?php echo number_format($view_sum ?? 0) ?></span>
      <span class="text-[11px] text-brand-600 font-semibold mt-1 inline-flex items-center gap-1">
        <i class="fa fa-eye text-[10px]"></i> Consultations
      </span>
    </div>
    <div class="w-12 h-12 rounded-xl bg-brand-50 text-brand-600 flex items-center justify-center text-xl">
      <i class="fa fa-chart-line"></i>
    </div>
  </div>

</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
  
  <!-- Left 2 Cols: Recent Submissions -->
  <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
      <h2 class="text-sm font-bold text-slate-900">Recent Submissions</h2>
      <a href="<?php echo base_url ?>facilitator/?page=my_archives" class="text-xs font-semibold text-brand-600 hover:underline">
        View All Archives &rarr;
      </a>
    </div>

    <?php if ($recent_subs && $recent_subs->num_rows > 0): ?>
      <div class="space-y-3">
        <?php while ($r = $recent_subs->fetch_assoc()): ?>
          <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
              <div class="flex items-center gap-2 mb-1">
                <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-white border border-slate-200 text-slate-700">
                  <?php echo htmlspecialchars($r['archive_code']) ?>
                </span>
                <span class="text-xs font-semibold text-slate-500">
                  <?php echo htmlspecialchars($r['course_name']) ?> &bull; <?php echo htmlspecialchars($r['year']) ?>
                </span>
                <?php if ($r['status'] == 1): ?>
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800">Released</span>
                <?php elseif ($r['status'] == 2): ?>
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-200 text-slate-700">Archived</span>
                <?php else: ?>
                  <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">Pending Review</span>
                <?php endif; ?>
              </div>
              <h3 class="text-xs sm:text-sm font-bold text-slate-900 hover:text-brand-600 line-clamp-1">
                <a href="<?php echo base_url ?>?page=view_archive&id=<?php echo $r['id'] ?>" target="_blank">
                  <?php echo htmlspecialchars($r['title']) ?>
                </a>
              </h3>
            </div>
            <div class="flex items-center gap-2 self-end sm:self-auto text-xs">
              <a href="<?php echo base_url ?>?page=view_archive&id=<?php echo $r['id'] ?>" target="_blank" 
                 class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 font-semibold text-[11px]">
                View
              </a>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="text-center py-10 text-slate-400 text-xs">
        You haven't submitted any research archives yet. Click "Submit New Research" above to get started!
      </div>
    <?php endif; ?>
  </div>

  <!-- Right 1 Col: Leaderboard -->
  <div class="bg-white rounded-2xl border border-slate-200 p-6 shadow-sm">
    <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
      <h2 class="text-sm font-bold text-slate-900 flex items-center gap-2">
        <i class="fa fa-trophy text-amber-500"></i> Most Viewed Works
      </h2>
    </div>

    <?php if ($leaderboard && $leaderboard->num_rows > 0): ?>
      <div class="space-y-3">
        <?php 
        $rank = 1;
        while ($l = $leaderboard->fetch_assoc()): 
        ?>
          <div class="p-3 rounded-xl bg-slate-50 border border-slate-100 flex items-center gap-3">
            <span class="w-6 h-6 rounded-full <?php echo $rank === 1 ? 'bg-amber-400 text-amber-950 font-black' : 'bg-slate-200 text-slate-700 font-bold' ?> text-xs flex items-center justify-center flex-shrink-0">
              <?php echo $rank++ ?>
            </span>
            <div class="flex-grow min-w-0">
              <h4 class="text-xs font-bold text-slate-900 truncate">
                <a href="<?php echo base_url ?>?page=view_archive&id=<?php echo $l['id'] ?>" target="_blank" class="hover:text-brand-600">
                  <?php echo htmlspecialchars($l['title']) ?>
                </a>
              </h4>
              <span class="text-[10px] text-slate-400"><?php echo htmlspecialchars($l['course_name']) ?> &bull; <?php echo $l['year'] ?></span>
            </div>
            <div class="text-right flex-shrink-0">
              <span class="text-xs font-black text-slate-800"><?php echo number_format($l['click_counter'] ?? 0) ?></span>
              <span class="block text-[9px] text-slate-400 uppercase">views</span>
            </div>
          </div>
        <?php endwhile; ?>
      </div>
    <?php else: ?>
      <div class="text-center py-10 text-slate-400 text-xs">
        No readership statistics recorded yet.
      </div>
    <?php endif; ?>
  </div>

</div>
