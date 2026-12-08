<?= $this->extend('layout/tempmain') ?>

<?= $this->section('links') ?>
<?= $this->endSection('links') ?>

<?= $this->section('content') ?>


<div class="menu-item d-flex">
<a href="javascript:;" class="app-sidebar-minify-btn ms-auto d-flex align-items-center text-decoration-none" data-toggle="app-sidebar-minify"><i class="fa fa-angle-double-left"></i></a>
</div>

</div>

</div>

</div>
<div class="app-sidebar-bg" data-bs-theme="dark"></div>
<div class="app-sidebar-mobile-backdrop"><a href="#" data-dismiss="app-sidebar-mobile" class="stretched-link"></a></div>


<div id="content" class="app-content">


<div class="row">

<div class="col-xl-12">

<div class="panel panel-inverse">

<div class="panel-heading">
<h4 class="panel-title">Fees Report</h4>
</div>
<div class="panel-body">
<table id="data-table-keytable" class="table table-striped table-bordered align-middle">
<thead>
<tr>



<th class="text-nowrap">Sr No</th>
<th class="text-nowrap">Fees Report</th>
<th class="text-nowrap">View</th>

</tr>
</thead>
<tbody>

<?php if (!empty($allowedFeesPages['scholarship_section'])): ?>
<tr>
    <td>1</td>
    <td>Scholarship Section</td>
    <td><a href="<?= base_url('fees_report/scholarship') ?>" class="btn btn-xl btn-warning">View</a></td>
</tr>
<?php else: ?>
<tr><td>1</td><td>Scholarship Section</td><td><small class="text-danger">You don't have access.</small></td></tr>
<?php endif; ?>

<?php if (!empty($allowedFeesPages['fees_collection'])): ?>
<tr>
    <td>2</td>
    <td>Fees Collection</td>
    <td><a href="<?= base_url('fees_report/fees') ?>" class="btn btn-xl btn-warning">View</a></td>
</tr>
<?php else: ?>
<tr><td>2</td><td>Fees Collection</td><td><small class="text-danger">You don't have access.</small></td></tr>
<?php endif; ?>

<?php if (!empty($allowedFeesPages['bus_fees_collection'])): ?>
<tr>
    <td>3</td>
    <td>Bus Fees Collection</td>
    <td><a href="<?= base_url('fees_report/bus') ?>" class="btn btn-xl btn-warning">View</a></td>
</tr>
<?php else: ?>
<tr><td>3</td><td>Bus Fees Collection</td><td><small class="text-danger">You don't have access.</small></td></tr>
<?php endif; ?>

<?php if (!empty($allowedFeesPages['collect_other_fees'])): ?>
<tr>
    <td>4</td>
    <td>Collect Other Fees</td>
    <td><a href="<?= base_url('fees_report/collect_other_fee') ?>" class="btn btn-xl btn-warning">View</a></td>
</tr>
<?php else: ?>
<tr><td>4</td><td>Collect Other Fees</td><td><small class="text-danger">You don't have access.</small></td></tr>
<?php endif; ?>

<?php if (!empty($allowedFeesPages['management_concession'])): ?>
<tr>
    <td>5</td>
    <td>Management Concession</td>
    <td><a href="<?= base_url('fees_report/management') ?>" class="btn btn-xl btn-warning">View</a></td>
</tr>
<?php else: ?>
<tr><td>5</td><td>Management Concession</td><td><small class="text-danger">You don't have access.</small></td></tr>
<?php endif; ?>

<?php if (!empty($allowedFeesPages['change_student_category'])): ?>
<tr>
    <td>6</td>
    <td>Change Student Category</td>
    <td><a href="<?= base_url('fees_report/category') ?>" class="btn btn-xl btn-warning">View</a></td>
</tr>
<?php else: ?>
<tr><td>6</td><td>Change Student Category</td><td><small class="text-danger">You don't have access.</small></td></tr>
<?php endif; ?>

<?php if (!empty($allowedFeesPages['change_student_fees_structure'])): ?>
<tr>
    <td>7</td>
    <td>Change Student Fees Structure</td>
    <td><a href="<?= base_url('fees_report/fees_structure') ?>" class="btn btn-xl btn-warning">View</a></td>
</tr>
<?php else: ?>
<tr><td>7</td><td>Change Student Fees Structure</td><td><small class="text-danger">You don't have access.</small></td></tr>
<?php endif; ?>

<?php if (!empty($allowedFeesPages['fees_report_page'])): ?>
<tr>
    <td>8</td>
    <td>Report</td>
    <td><a href="<?= base_url('fees_report/report') ?>" class="btn btn-xl btn-warning">View</a></td>
</tr>
<?php else: ?>
<tr><td>8</td><td>Report</td><td><small class="text-danger">You don't have access.</small></td></tr>
<?php endif; ?>

</tbody>
</table>
</div>
<div class="hljs-wrapper">
<pre><code class="html" data-url="<?= base_url('assets/data/table-manage/keytable.json'); ?>"></code></pre>
</div>
</div>
</div></div>
</div>
</div>
<a href="javascript:;" class="btn btn-icon btn-circle btn-theme btn-scroll-to-top" data-toggle="scroll-to-top"><i class="fa fa-angle-up"></i></a>
</div>
<?= $this->endSection() ?>

