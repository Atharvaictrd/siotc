
<?= $this->extend('layout/tempmain') ?>
<?= $this->section('content') ?>

<div id="content" class="app-content">
    <div class="col-xl-12">

        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success">
                <?= esc(session()->getFlashdata('success')) ?>
            </div>
        <?php endif; ?>

        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger">
                <?= esc(session()->getFlashdata('error')) ?>
            </div>
        <?php endif; ?>

        <!-- CREATE ROLE -->
        <div class="panel panel-inverse">
            <div class="panel-heading">
                <h4 class="panel-title">Create Role</h4>
            </div>

            <div class="panel-body">
                <form method="post" action="<?= base_url('save_role') ?>">
                    <?= csrf_field() ?>

                    <div class="form-group">
                        <label>Role Name</label>
                        <input type="text"
                               name="role_name"
                               class="form-control"
                               style="max-width:350px"
                               placeholder="Enter role name"
                               value="<?= esc(old('role_name') ?? '') ?>"
                               required>
                    </div>

                    <?php if ($canAddRole): ?>
                        <button type="submit" class="btn btn-success">
                            Create Role
                        </button>
                    <?php endif; ?>

                    <button type="reset" class="btn btn-danger">
                        Reset
                    </button>
                </form>
            </div>
        </div>

        <!-- ASSIGN PERMISSIONS -->
        <div class="panel panel-inverse">
            <div class="panel-heading">
                <h4 class="panel-title">Assign Permissions</h4>
            </div>

            <div class="panel-body">

                <form method="get" action="<?= base_url('create_role') ?>">
                    <div class="row align-items-end">
                        <div class="col-md-4">
                            <label>Select Role</label>
                            <select name="role_id" class="form-control"
                                    onchange="this.form.submit()" required>
                                <option value="">-- Select Role --</option>

                                <?php foreach ($roles as $role): ?>
                                    <option value="<?= $role['role_id'] ?>"
                                        <?= (string)$selectedRole === (string)$role['role_id'] ? 'selected' : '' ?>>
                                        <?= esc($role['role_name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </form>

                <?php if (!empty($selectedRole)): ?>

                    <hr>

                    <form method="post" action="<?= base_url('save-role-permissions') ?>"
                          id="permissionForm">

                        <?= csrf_field() ?>

                        <input type="hidden" name="role_id"
                               value="<?= esc($selectedRole) ?>">

                        <?php if ($canEditRole): ?>
                            <div class="mb-3">
                                <button type="button" class="btn btn-primary btn-sm"
                                        onclick="setAllPermissions(true)">
                                    Select All
                                </button>

                                <button type="button" class="btn btn-default btn-sm"
                                        onclick="setAllPermissions(false)">
                                    Clear All
                                </button>
                            </div>
                        <?php endif; ?>

                        <?php
                        $modulesByParent = [];
                        foreach ($modules as $module) {
                            $parentId = $module['parent_id'] ?? '';
                            if ($parentId === 0 || $parentId === '0') {
                                $parentId = '';
                            }
                            $modulesByParent[(string) $parentId][] = $module;
                        }

                        $orderedModules = [];
                        $appendModules = function ($parentId = '', $depth = 0, $ancestorIds = []) use (
                            &$appendModules,
                            &$orderedModules,
                            $modulesByParent
                        ) {
                            foreach ($modulesByParent[(string) $parentId] ?? [] as $module) {
                                $moduleId = (string) $module['module_id'];
                                $module['_depth'] = $depth;
                                $module['_ancestor_ids'] = $ancestorIds;
                                $module['_has_children'] = !empty($modulesByParent[$moduleId]);
                                $orderedModules[] = $module;

                                $childAncestors = $ancestorIds;
                                $childAncestors[] = $moduleId;
                                $appendModules($moduleId, $depth + 1, $childAncestors);
                            }
                        };
                        $appendModules();

                        $permissionIdsByModule = [];
                        foreach ($permissions as $permissionRow) {
                            $moduleKey = (string) $permissionRow['module_id'];
                            $actionKey = strtolower((string) $permissionRow['action_name']);

                            if (!isset($permissionIdsByModule[$moduleKey][$actionKey])) {
                                $permissionIdsByModule[$moduleKey][$actionKey] =
                                    $permissionRow['permission_id'];
                            }
                        }
                        ?>

                        <div class="table-responsive permission-hierarchy">
                            <table class="table table-bordered table-striped align-middle mb-3">
                                <thead>
                                    <tr>
                                        <th>Module / Page</th>
                                        <th class="text-center">View</th>
                                        <th class="text-center">Add</th>
                                        <th class="text-center">Edit</th>
                                        <th class="text-center">Delete</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orderedModules as $module): ?>
                                        <?php $moduleId = (string) $module['module_id']; ?>
                                        <?php
                                        $moduleRoute = strtolower(trim(trim((string) ($module['route'] ?? ''), '/')));
                                        $isDashboard = strtolower(trim((string) ($module['module_key'] ?? ''))) === 'dashboard'
                                            || $moduleRoute === 'dashboard';
                                        ?>
                                        <tr
                                            class="module-row <?= $module['_has_children'] ? 'module-parent' : '' ?>"
                                            data-module-id="<?= esc($moduleId, 'attr') ?>"
                                            data-ancestor-ids="<?= esc(implode(',', $module['_ancestor_ids']), 'attr') ?>"
                                        >
                                            <td style="padding-left: <?= 12 + ($module['_depth'] * 22) ?>px">
                                                <?php if ($module['_has_children']): ?>
                                                    <input
                                                        type="checkbox"
                                                        class="group-checkbox"
                                                        data-module-id="<?= esc($moduleId, 'attr') ?>"
                                                        aria-label="<?= esc('Select permissions for ' . $module['module_name'] . ' and its child pages', 'attr') ?>"
                                                        title="Select permissions for this module and its child pages"
                                                    >
                                                <?php endif; ?>
                                                <span><?= esc($module['module_name']) ?></span>
                                            </td>

                                            <?php foreach (['view', 'add', 'edit', 'delete'] as $action): ?>
                                                <?php $permissionId = $permissionIdsByModule[$moduleId][$action] ?? null; ?>
                                                <td class="text-center">
                                                    <?php if ($permissionId): ?>
                                                        <?php if ($isDashboard): ?>
                                                            <input
                                                                type="checkbox"
                                                                class="permission-checkbox dashboard-permission-checkbox"
                                                                value="<?= esc((string) $permissionId, 'attr') ?>"
                                                                data-module-id="<?= esc($moduleId, 'attr') ?>"
                                                                checked
                                                                disabled
                                                                title="Dashboard permission cannot be removed"
                                                            >
                                                            <input
                                                                type="hidden"
                                                                name="permissions[]"
                                                                value="<?= esc((string) $permissionId, 'attr') ?>"
                                                            >
                                                        <?php else: ?>
                                                            <input
                                                                type="checkbox"
                                                                class="permission-checkbox"
                                                                name="permissions[]"
                                                                value="<?= esc((string) $permissionId, 'attr') ?>"
                                                                data-module-id="<?= esc($moduleId, 'attr') ?>"
                                                                <?= in_array((int) $permissionId, $assignedPermissions, true) ? 'checked' : '' ?>
                                                            >
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($canEditRole): ?>
                            <button type="submit" class="btn btn-success">
                                Save Permissions
                            </button>
                        <?php endif; ?>

                    </form>

                <?php else: ?>
                    <div class="alert alert-info">
                        Please select a role to assign permissions.
                    </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- ROLE LIST -->
        <div class="panel panel-inverse">
            <div class="panel-heading">
                <h4 class="panel-title">Role List</h4>
            </div>

            <div class="panel-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th width="60">#</th>
                                <th>Role Name</th>
                                <th>Assigned Modules</th>
                                <th width="100">Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php if (!empty($roles)): ?>
                                <?php $i = 1; ?>

                                <?php foreach ($roles as $role): ?>
                                    <tr>
                                        <td><?= $i++ ?></td>

                                        <td>
                                            <strong><?= esc($role['role_name']) ?></strong>
                                        </td>

                                        <td>
                                            <?php
                                            $assigned = $assignedModulesByRole[$role['role_id']] ?? [];
                                            ?>

                                            <?php if (!empty($assigned)): ?>
                                                <?php foreach (array_unique($assigned) as $moduleName): ?>
                                                    <span class="badge bg-primary me-1">
                                                        <?= esc($moduleName) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span class="text-muted">No modules assigned</span>
                                            <?php endif; ?>
                                        </td>

                                        <td>
                                            <?php if ($canEditRole): ?>
                                                <a href="<?= base_url('create_role?role_id=' . $role['role_id']) ?>"
                                                   class="btn btn-primary btn-sm">
                                                    <i class="fa fa-edit"></i> Edit
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>

                            <?php else: ?>
                                <tr>
                                    <td colspan="4" class="text-center">
                                        No roles found.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

<style>
    .permission-hierarchy .module-parent {
        background-color: #f5f7fa;
        font-weight: 600;
    }

    .permission-hierarchy .group-checkbox {
        margin-right: 8px;
        vertical-align: middle;
    }
</style>

<script>
function setAllPermissions(checked) {
    document.querySelectorAll('.permission-checkbox').forEach(function(box) {
        if (!box.disabled) {
            box.checked = checked;
        }
    });

    updateGroupCheckboxes();
}

function toggleGroupPermissions(groupCheckbox) {
    getBranchPermissionCheckboxes(groupCheckbox.dataset.moduleId).forEach(function(box) {
        if (!box.disabled) {
            box.checked = groupCheckbox.checked;
        }
    });

    updateGroupCheckboxes();
}

function getBranchPermissionCheckboxes(moduleId) {
    const checkboxes = [];

    document.querySelectorAll('.module-row').forEach(function(row) {
        const ancestors = row.dataset.ancestorIds
            ? row.dataset.ancestorIds.split(',')
            : [];

        if (row.dataset.moduleId === moduleId || ancestors.includes(moduleId)) {
            row.querySelectorAll('.permission-checkbox').forEach(function(box) {
                checkboxes.push(box);
            });
        }
    });

    return checkboxes;
}

function updateGroupCheckboxes() {
    document.querySelectorAll('.group-checkbox').forEach(function(groupCheckbox) {
        const boxes = getBranchPermissionCheckboxes(groupCheckbox.dataset.moduleId);
        const checkedCount = boxes.filter(function(box) {
            return box.checked;
        }).length;

        groupCheckbox.checked = boxes.length > 0 && checkedCount === boxes.length;
        groupCheckbox.indeterminate = checkedCount > 0 && checkedCount < boxes.length;
    });
}

document.querySelectorAll('.group-checkbox').forEach(function(box) {
    box.addEventListener('change', function() {
        toggleGroupPermissions(box);
    });
});

document.querySelectorAll('.permission-checkbox').forEach(function(box) {
    box.addEventListener('change', updateGroupCheckboxes);
});

updateGroupCheckboxes();
</script>

<?= $this->endSection() ?>
