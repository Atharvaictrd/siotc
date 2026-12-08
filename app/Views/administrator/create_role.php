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
                    <?php else: ?>
                        <div class="alert alert-warning mt-2" role="alert">
                            You do not have permission to create roles. Ask an administrator to grant you the Add permission for Roles &amp; Permissions.
                        </div>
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

                    <?php if (!empty($selectedRoleIsDeveloper) && !$canManageSpecialPermission): ?>
                        <div class="alert alert-warning" role="alert">
                            The Developer role and its permissions can only be changed by a Developer.
                        </div>
                    <?php else: ?>
                    <form method="post" action="<?= base_url('save-role-permissions') ?>"
                          id="permissionForm" autocomplete="off">

                        <?= csrf_field() ?>

                        <input type="hidden" name="role_id"
                               value="<?= esc($selectedRole) ?>">

                        <?php
                        $modulesByParent = [];
                        $moduleById = [];
                        foreach ($modules as $module) {
                            $moduleId = (string) $module['module_id'];
                            $parentId = (string) (int) ($module['parent_id'] ?? 0);
                            $moduleById[$moduleId] = $module;
                            $modulesByParent[$parentId][] = $module;
                        }

                        $topLevelModules = [];
                        foreach ($modules as $module) {
                            $parentId = (string) (int) ($module['parent_id'] ?? 0);
                            if ($parentId === '0' || !isset($moduleById[$parentId])) {
                                $topLevelModules[] = $module;
                            }
                        }

                        $permissionIdsByModule = [];
                        foreach ($permissions as $permissionRow) {
                            $moduleId = (string) $permissionRow['module_id'];
                            $action = strtolower(trim((string) $permissionRow['action_name']));
                            $permissionIdsByModule[$moduleId][$action] = (int) $permissionRow['permission_id'];
                        }

                        $tableActions = ['view', 'add', 'edit', 'delete'];
                        foreach ($permissions as $permissionRow) {
                            if (strtolower(trim((string) $permissionRow['action_name'])) === 'export') {
                                $tableActions[] = 'export';
                                break;
                            }
                        }

                        $collectSectionRows = function ($module, $path = [], $ancestorIds = [], $visited = []) use (
                            &$collectSectionRows,
                            $modulesByParent
                        ) {
                            $moduleId = (string) $module['module_id'];
                            if (isset($visited[$moduleId])) {
                                return [];
                            }

                            $visited[$moduleId] = true;
                            $path[] = $module['module_name'];
                            $rows = [[
                                'module' => $module,
                                'path' => $path,
                                'ancestor_ids' => $ancestorIds,
                            ]];

                            $childAncestors = $ancestorIds;
                            $childAncestors[] = $moduleId;
                            foreach ($modulesByParent[$moduleId] ?? [] as $child) {
                                $rows = array_merge(
                                    $rows,
                                    $collectSectionRows($child, $path, $childAncestors, $visited)
                                );
                            }

                            return $rows;
                        };

                        $hasModulePermissions = function ($module) use ($permissionIdsByModule) {
                            return !empty($permissionIdsByModule[(string) $module['module_id']]);
                        };

                        $specialPermissionId = null;
                        foreach ($permissions as $permissionRow) {
                            if (
                                strtolower(trim((string) ($permissionRow['module_key'] ?? ''))) === 'create_user'
                                && strtolower(trim((string) $permissionRow['action_name'])) === 'user_permission_override'
                            ) {
                                $specialPermissionId = (int) $permissionRow['permission_id'];
                                break;
                            }
                        }

                        $getSectionActions = function ($rows) use ($permissionIdsByModule, $tableActions) {
                            $sectionActions = [];
                            foreach ($rows as $row) {
                                $moduleId = (string) $row['module']['module_id'];
                                foreach ($tableActions as $action) {
                                    if (isset($permissionIdsByModule[$moduleId][$action])) {
                                        $sectionActions[$action] = true;
                                    }
                                }
                            }

                            return array_keys($sectionActions);
                        };

                        $renderSectionRows = function ($rows) use (
                            $permissionIdsByModule,
                            $assignedPermissions,
                            $tableActions
                        ) {
                            foreach ($rows as $row):
                                $module = $row['module'];
                                $moduleId = (string) $module['module_id'];
                                $moduleRoute = strtolower(trim(trim((string) ($module['route'] ?? ''), '/')));
                                $isDashboard = strtolower(trim((string) ($module['module_key'] ?? ''))) === 'dashboard'
                                    || $moduleRoute === 'dashboard';
                                ?>
                                <tr
                                    class="module-row"
                                    data-module-id="<?= esc($moduleId, 'attr') ?>"
                                    data-ancestor-ids="<?= esc(implode(',', $row['ancestor_ids']), 'attr') ?>"
                                >
                                    <td><?= esc(implode(' > ', $row['path'])) ?></td>

                                    <?php foreach ($tableActions as $action): ?>
                                        <?php $permissionId = $permissionIdsByModule[$moduleId][$action] ?? null; ?>
                                        <td class="text-center">
                                            <?php if ($permissionId): ?>
                                                <?php if ($isDashboard && $action !== 'export'): ?>
                                                    <input
                                                        type="checkbox"
                                                        class="permission-checkbox dashboard-permission-checkbox"
                                                        value="<?= esc((string) $permissionId, 'attr') ?>"
                                                        data-module-id="<?= esc($moduleId, 'attr') ?>"
                                                        data-action="<?= esc($action, 'attr') ?>"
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
                                                        data-action="<?= esc($action, 'attr') ?>"
                                                        <?= in_array((int) $permissionId, $assignedPermissions, true) ? 'checked' : '' ?>
                                                    >
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach;
                        };
                        ?>

                        <?php if ($canEditSelectedRole): ?>
                            <div class="permission-toolbar mb-3">
                                <button type="button" class="btn btn-sm btn-outline-primary"
                                        onclick="setAllPermissions(true)">
                                    Select All
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary"
                                        onclick="setAllPermissions(false)">
                                    Clear All
                                </button>
                            </div>
                        <?php endif; ?>

                        <?php
                        $renderPermissionTable = function ($rows, $sectionId) use (
                            $tableActions,
                            $renderSectionRows
                        ) {
                            ?>
                            <div id="<?= esc($sectionId, 'attr') ?>" class="table-responsive section-permission-content">
                                <table class="table table-sm table-bordered table-striped align-middle mb-0 perm-table">
                                    <thead>
                                        <tr>
                                            <th>Page</th>
                                            <?php foreach ($tableActions as $action): ?>
                                                <th class="text-center"><?= ucfirst($action) ?></th>
                                            <?php endforeach; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php $renderSectionRows($rows); ?>
                                    </tbody>
                                </table>
                            </div>
                            <?php
                        };
                        ?>

                        <?php foreach ($topLevelModules as $rootIndex => $rootModule): ?>
                            <?php
                            $rootId = (string) $rootModule['module_id'];
                            $rootChildren = $modulesByParent[$rootId] ?? [];
                            $hasSameNameChildPage = false;
                            foreach ($rootChildren as $child) {
                                if (
                                    strcasecmp(trim((string) $child['module_name']), trim((string) $rootModule['module_name'])) === 0
                                    && $hasModulePermissions($child)
                                ) {
                                    $hasSameNameChildPage = true;
                                    break;
                                }
                            }
                            $rootPermissionIds = array_values($permissionIdsByModule[$rootId] ?? []);
                            $rootHasAssignedPermissions = array_intersect(
                                $rootPermissionIds,
                                $assignedPermissions
                            ) !== [];
                            $rootHasOwnPage = !empty($rootModule['route'])
                                || (
                                    $hasModulePermissions($rootModule)
                                    && (!$hasSameNameChildPage || $rootHasAssignedPermissions)
                                );
                            $sections = [];

                            if ($rootHasOwnPage) {
                                $sections[] = [
                                    'name' => $rootModule['module_name'],
                                    'rows' => [[
                                        'module' => $rootModule,
                                        'path' => [$rootModule['module_name']],
                                        'ancestor_ids' => [],
                                    ]],
                                ];
                            }

                            foreach ($rootChildren as $child) {
                                $sections[] = [
                                    'name' => $child['module_name'],
                                    'rows' => $collectSectionRows($child, [], [$rootId]),
                                ];
                            }

                            if ($sections === []) {
                                continue;
                            }
                            $moduleBodyId = 'permission-module-' . $rootId . '-' . $rootIndex;
                            ?>
                            <div class="panel panel-default permission-module mb-3">
                                <div class="panel-heading permission-module-heading">
                                    <label class="permission-module-label">
                                        <input
                                            type="checkbox"
                                            class="group-checkbox"
                                            data-module-id="<?= esc($rootId, 'attr') ?>"
                                            aria-label="<?= esc('Select all permissions for ' . $rootModule['module_name'], 'attr') ?>"
                                        >
                                        <strong><?= esc($rootModule['module_name']) ?></strong>
                                    </label>
                                    <button
                                        type="button"
                                        class="btn btn-default btn-xs module-toggle"
                                        aria-expanded="true"
                                        aria-controls="<?= esc($moduleBodyId, 'attr') ?>"
                                        onclick="toggleModulePanel(this)"
                                    >
                                        <i class="fa fa-chevron-up"></i>
                                    </button>
                                </div>
                                <div id="<?= esc($moduleBodyId, 'attr') ?>" class="panel-body permission-module-body">
                                    <?php foreach ($sections as $sectionIndex => $section): ?>
                                        <?php
                                        $sectionId = 'permission-section-' . $rootId . '-' . $sectionIndex . '-' . $rootIndex;
                                        $sectionActions = $getSectionActions($section['rows']);
                                        ?>
                                        <div class="permission-section mb-2">
                                            <div class="permission-section-heading">
                                                <label class="permission-section-label">
                                                    <input
                                                        type="checkbox"
                                                        class="section-checkbox"
                                                        data-target="<?= esc($sectionId, 'attr') ?>"
                                                        aria-label="<?= esc('Select all permissions for ' . $section['name'], 'attr') ?>"
                                                    >
                                                    <strong><?= esc($section['name']) ?></strong>
                                                </label>
                                                <?php if ($canEditSelectedRole): ?>
                                                    <div class="permission-section-actions">
                                                        <button type="button"
                                                                class="btn btn-xs btn-outline-primary section-action"
                                                                data-target="<?= esc($sectionId, 'attr') ?>"
                                                                data-action="all">Select All</button>
                                                        <?php foreach ($sectionActions as $action): ?>
                                                            <button type="button"
                                                                    class="btn btn-xs btn-outline-secondary section-action"
                                                                    data-target="<?= esc($sectionId, 'attr') ?>"
                                                                    data-action="<?= esc($action, 'attr') ?>"><?= ucfirst($action) ?> All</button>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <?php $renderPermissionTable($section['rows'], $sectionId); ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php if ($canManageSpecialPermission && $specialPermissionId !== null): ?>
                            <div class="panel panel-default mt-3">
                                <div class="panel-heading">
                                    <strong>Special Permissions</strong>
                                </div>
                                <div class="panel-body">
                                    <label>
                                        <input
                                            type="checkbox"
                                            name="permissions[]"
                                            value="<?= esc((string) $specialPermissionId, 'attr') ?>"
                                            <?= in_array($specialPermissionId, $assignedPermissions, true) ? 'checked' : '' ?>
                                        >
                                        User Permission - Override
                                    </label>
                                    <div class="text-muted">
                                        Allows users with this role to edit any user's individual permission overrides, including their own.
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if ($canEditSelectedRole): ?>
                            <button type="submit" class="btn btn-success">
                                Save Permissions
                            </button>
                        <?php endif; ?>

                    </form>
                    <?php endif; ?>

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
                                            <?php if (
                                                $canEditRole
                                                && (
                                                    !in_array((int) $role['role_id'], $protectedRoleIds, true)
                                                    || $canManageSpecialPermission
                                                )
                                            ): ?>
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
    .permission-module {
        border: 1px solid #dce3eb;
        border-radius: 4px;
    }

    .permission-module-heading,
    .permission-section-heading {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }

    .permission-module-heading {
        background: #f5f7fa;
    }

    .permission-module-label,
    .permission-section-label {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        margin: 0;
        cursor: pointer;
    }

    .permission-section {
        border: 1px solid #dce3eb;
        border-radius: 4px;
    }

    .permission-section-heading {
        padding: 8px 10px;
        background: #f5f7fa;
    }

    .permission-section-actions {
        display: flex;
        align-items: center;
        gap: 4px;
        flex-wrap: wrap;
    }

    .perm-table th,
    .perm-table td {
        font-size: 13px;
        vertical-align: middle;
    }

    .perm-table th:first-child {
        min-width: 250px;
    }

    .permission-section-content {
        overflow-x: auto;
    }
</style>

<script>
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

function setAllPermissions(checked) {
    document.querySelectorAll('.permission-checkbox').forEach(function(box) {
        if (!box.disabled) {
            box.checked = checked;
        }
    });
    updatePermissionCheckboxes();
}

function updateCheckboxState(checkbox, boxes) {
    const checkedCount = boxes.filter(function(box) {
        return box.checked;
    }).length;

    checkbox.checked = boxes.length > 0 && checkedCount === boxes.length;
    checkbox.indeterminate = checkedCount > 0 && checkedCount < boxes.length;
}

function updatePermissionCheckboxes() {
    document.querySelectorAll('.group-checkbox').forEach(function(checkbox) {
        updateCheckboxState(
            checkbox,
            getBranchPermissionCheckboxes(checkbox.dataset.moduleId)
        );
    });

    document.querySelectorAll('.section-checkbox').forEach(function(checkbox) {
        const section = document.getElementById(checkbox.dataset.target);
        if (section) {
            updateCheckboxState(
                checkbox,
                Array.from(section.querySelectorAll('.permission-checkbox'))
            );
        }
    });

    updateSectionActionButtons();
}

function toggleModulePermissions(checkbox) {
    getBranchPermissionCheckboxes(checkbox.dataset.moduleId).forEach(function(box) {
        if (!box.disabled) {
            box.checked = checkbox.checked;
        }
    });
    updatePermissionCheckboxes();
}

function toggleSectionPermissions(checkbox) {
    const section = document.getElementById(checkbox.dataset.target);
    if (!section) {
        return;
    }

    section.querySelectorAll('.permission-checkbox').forEach(function(box) {
        if (!box.disabled) {
            box.checked = checkbox.checked;
        }
    });
    updatePermissionCheckboxes();
}

function updateSectionActionButtons() {
    document.querySelectorAll('.section-action').forEach(function(button) {
        const section = document.getElementById(button.dataset.target);
        if (!section) {
            return;
        }

        const action = button.dataset.action;
        const boxes = Array.from(section.querySelectorAll('.permission-checkbox'))
            .filter(function(box) {
                return !box.disabled &&
                    (action === 'all' || box.dataset.action === action);
            });
        const allChecked = boxes.length > 0 && boxes.every(function(box) {
            return box.checked;
        });
        const actionName = action === 'all'
            ? 'All'
            : action.charAt(0).toUpperCase() + action.slice(1);

        button.textContent = allChecked
            ? 'Clear ' + actionName
            : (action === 'all' ? 'Select All' : actionName + ' All');
        button.classList.toggle('btn-secondary', allChecked);
        button.classList.toggle('btn-outline-secondary', !allChecked);
    });
}

function toggleSectionAction(button) {
    const section = document.getElementById(button.dataset.target);
    if (!section) {
        return;
    }

    const action = button.dataset.action;
    const boxes = Array.from(section.querySelectorAll('.permission-checkbox'))
        .filter(function(box) {
            return !box.disabled &&
                (action === 'all' || box.dataset.action === action);
        });
    const shouldCheck = !boxes.every(function(box) {
        return box.checked;
    });

    boxes.forEach(function(box) {
        box.checked = shouldCheck;
    });
    updatePermissionCheckboxes();
}

function toggleModulePanel(button) {
    const panel = document.getElementById(button.getAttribute('aria-controls'));
    if (!panel) {
        return;
    }

    const isExpanded = button.getAttribute('aria-expanded') === 'true';
    button.setAttribute('aria-expanded', String(!isExpanded));
    panel.style.display = isExpanded ? 'none' : '';

    const icon = button.querySelector('i');
    if (icon) {
        icon.classList.toggle('fa-chevron-up', !isExpanded);
        icon.classList.toggle('fa-chevron-down', isExpanded);
    }
}

document.querySelectorAll('.group-checkbox').forEach(function(checkbox) {
    checkbox.addEventListener('change', function() {
        toggleModulePermissions(checkbox);
    });
});

document.querySelectorAll('.section-checkbox').forEach(function(checkbox) {
    checkbox.addEventListener('change', function() {
        toggleSectionPermissions(checkbox);
    });
});

document.querySelectorAll('.permission-checkbox').forEach(function(checkbox) {
    checkbox.addEventListener('change', updatePermissionCheckboxes);
});

document.querySelectorAll('.section-action').forEach(function(button) {
    button.addEventListener('click', function() {
        toggleSectionAction(button);
    });
});

updatePermissionCheckboxes();
</script>

<?= $this->endSection() ?>
