<?= $this->extend('layout/tempmain') ?>

<?= $this->section('content') ?>
<div class="menu-item d-flex">
    <a href="javascript:;" class="app-sidebar-minify-btn ms-auto d-flex align-items-center text-decoration-none" data-toggle="app-sidebar-minify">
        <i class="fa fa-angle-double-left"></i>
    </a>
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
                    <h4 class="panel-title">Activity Logs</h4>
                </div>
                <div class="panel-body">
                    <div class="d-flex justify-content-between align-items-end flex-wrap gap-3 mb-3">
                        <div>
                            <label for="logPageSize" class="form-label">Show</label>
                            <select id="logPageSize" class="form-select form-select-sm" style="width:auto;">
                                <option value="10">10</option>
                                <option value="25">25</option>
                                <option value="50">50</option>
                                <option value="100">100</option>
                                <option value="-1">All</option>
                            </select>
                            <span>entries</span>
                        </div>
                        <div>
                            <label for="logSearch" class="form-label">Search:</label>
                            <input id="logSearch" type="search" class="form-control form-control-sm">
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="activityLogsTable" class="table table-striped table-bordered align-middle">
                            <thead>
                                <tr>
                                    <th class="log-sort" data-sort="number">ID</th>
                                    <th class="log-sort" data-sort="number">User ID</th>
                                    <th class="log-sort" data-sort="text">Performed By</th>
                                    <th class="log-sort" data-sort="text">User Role</th>
                                    <th class="log-sort" data-sort="text">Module</th>
                                    <th class="log-sort" data-sort="text">Activity</th>
                                    <th class="log-sort" data-sort="number">Record ID</th>
                                    <th class="log-sort" data-sort="text">What Happened</th>
                                    <th>Details</th>
                                    <th class="log-sort" data-sort="date">Date &amp; Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td><?= esc((string) ($log['id'] ?? '')) ?></td>
                                        <td><?= esc((string) ($log['user_id'] ?? '')) ?></td>
                                        <td><?= esc((string) ($log['user_name'] ?? 'Unknown User')) ?></td>
                                        <td><?= esc((string) ($log['user_role'] ?? 'Unknown Role')) ?></td>
                                        <td><?= esc((string) ($log['module'] ?? '')) ?></td>
                                        <td><?= esc((string) ($log['action'] ?? '')) ?></td>
                                        <td><?= esc((string) ($log['record_id'] ?? '')) ?></td>
                                        <td><?= esc((string) ($log['summary'] ?? $log['description'] ?? '')) ?></td>
                                        <td>
                                            <button
                                                type="button"
                                                class="btn btn-primary btn-sm view-log-details"
                                                data-user="<?= esc((string) ($log['user_name'] ?? ''), 'attr') ?>"
                                                data-role="<?= esc((string) ($log['user_role'] ?? ''), 'attr') ?>"
                                                data-ip="<?= esc((string) ($log['ip_address'] ?? ''), 'attr') ?>"
                                                data-summary="<?= esc((string) ($log['summary'] ?? $log['description'] ?? ''), 'attr') ?>"
                                                data-changes="<?= esc(json_encode($log['change_details'] ?? []), 'attr') ?>"
                                            >View Details</button>
                                        </td>
                                        <td><?= esc((string) ($log['created_at'] ?? '')) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <span id="logEntrySummary" aria-live="polite"></span>
                        <div>
                            <button type="button" id="logPrevious" class="btn btn-default btn-sm">Previous</button>
                            <button type="button" id="logNext" class="btn btn-default btn-sm">Next</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<dialog id="logDetailsDialog" style="width:min(720px, 95vw); max-height:85vh; border:0; border-radius:6px; box-shadow:0 12px 40px rgba(0,0,0,.3);">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Activity Log Details</h4>
        <button type="button" id="closeLogDetails" class="btn btn-default btn-sm">Close</button>
    </div>
    <p><strong>What Happened:</strong> <span id="logDetailSummary"></span></p>
    <p><strong>IP Address:</strong> <span id="logDetailIp"></span></p>
    <h5>Changes</h5>
    <ul id="logDetailChanges" class="mb-0"></ul>
</dialog>

<style>
    #activityLogsTable th.log-sort {
        cursor: pointer;
        white-space: nowrap;
    }
    #activityLogsTable td {
        vertical-align: middle;
    }
    #logDetailsDialog::backdrop {
        background: rgba(0, 0, 0, .45);
    }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var table = document.getElementById('activityLogsTable');
    var body = table.tBodies[0];
    var search = document.getElementById('logSearch');
    var pageSize = document.getElementById('logPageSize');
    var summary = document.getElementById('logEntrySummary');
    var previous = document.getElementById('logPrevious');
    var next = document.getElementById('logNext');
    var page = 1;

    function matchingRows() {
        var term = search.value.trim().toLocaleLowerCase();
        return Array.prototype.filter.call(body.rows, function (row) {
            return row.textContent.toLocaleLowerCase().indexOf(term) !== -1;
        });
    }

    function renderRows() {
        var matches = matchingRows();
        var size = parseInt(pageSize.value, 10);
        var totalPages = size === -1 ? 1 : Math.max(1, Math.ceil(matches.length / size));
        page = Math.min(page, totalPages);

        Array.prototype.forEach.call(body.rows, function (row) {
            row.hidden = true;
        });

        var start = size === -1 ? 0 : (page - 1) * size;
        var end = size === -1 ? matches.length : Math.min(start + size, matches.length);
        for (var index = start; index < end; index++) {
            matches[index].hidden = false;
        }

        summary.textContent = matches.length === 0
            ? 'Showing 0 entries'
            : 'Showing ' + (start + 1) + ' to ' + end + ' of ' + matches.length + ' entries';
        previous.disabled = page <= 1;
        next.disabled = page >= totalPages;
    }

    search.addEventListener('input', function () {
        page = 1;
        renderRows();
    });
    pageSize.addEventListener('change', function () {
        page = 1;
        renderRows();
    });
    previous.addEventListener('click', function () {
        page--;
        renderRows();
    });
    next.addEventListener('click', function () {
        page++;
        renderRows();
    });

    Array.prototype.forEach.call(table.tHead.rows[0].cells, function (heading, columnIndex) {
        if (!heading.classList.contains('log-sort')) {
            return;
        }

        var ascending = true;
        heading.addEventListener('click', function () {
            var rows = Array.prototype.slice.call(body.rows);
            var type = heading.getAttribute('data-sort');
            rows.sort(function (left, right) {
                var leftValue = left.cells[columnIndex].textContent.trim();
                var rightValue = right.cells[columnIndex].textContent.trim();
                var comparison;

                if (type === 'number') {
                    comparison = (parseFloat(leftValue) || 0) - (parseFloat(rightValue) || 0);
                } else if (type === 'date') {
                    comparison = (Date.parse(leftValue) || 0) - (Date.parse(rightValue) || 0);
                } else {
                    comparison = leftValue.localeCompare(rightValue, undefined, {numeric: true, sensitivity: 'base'});
                }

                return ascending ? comparison : -comparison;
            });
            rows.forEach(function (row) {
                body.appendChild(row);
            });
            ascending = !ascending;
            page = 1;
            renderRows();
        });
    });

    var detailsDialog = document.getElementById('logDetailsDialog');
    document.querySelectorAll('.view-log-details').forEach(function (button) {
        button.addEventListener('click', function () {
            var user = button.dataset.user || 'Unknown User';
            var role = button.dataset.role || 'Unknown Role';
            var summary = button.dataset.summary || 'Activity recorded.';
            var changes = JSON.parse(button.dataset.changes || '[]');

            document.getElementById('logDetailSummary').textContent =
                user + ' (' + role + '): ' + summary;
            document.getElementById('logDetailIp').textContent = button.dataset.ip || 'N/A';

            var changesList = document.getElementById('logDetailChanges');
            changesList.textContent = '';
            changes.forEach(function (change) {
                var item = document.createElement('li');
                item.textContent = change;
                changesList.appendChild(item);
            });

            detailsDialog.showModal();
        });
    });
    document.getElementById('closeLogDetails').addEventListener('click', function () {
        detailsDialog.close();
    });

    renderRows();
});
</script>
<?= $this->endSection() ?>
