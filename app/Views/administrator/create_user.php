  <?= $this->extend('layout/tempmain') ?>
  <?= $this->section('content') ?>

  <div id="content" class="app-content">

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

      <?php if (session()->has('validation')): ?>
          <div class="alert alert-danger">
              <?= session('validation')->listErrors() ?>
          </div>
      <?php endif; ?>

      <!-- USER LIST -->
      <div class="panel panel-inverse">
          <div class="panel-heading d-flex justify-content-between align-items-center">
              <h4 class="panel-title">User List (<?= count($users) ?>)</h4>

              <?php if ($canAddUser): ?>
                  <button type="button"
                          class="btn btn-primary btn-sm"
                          onclick="showCreateUserForm()">
                      + Create User
                  </button>
              <?php endif; ?>
          </div>

          <div class="panel-body">

              <div class="table-responsive">
                  <table class="table table-bordered table-striped">

                      <thead>
                          <tr>
                              <th>#</th>
                              <th>Full Name</th>
                              <th>Email</th>
                              <th>Mobile</th>
                              <th>Role</th>
                              <th>Permissions</th>
                              <th>Address</th>
                              <th>Action</th>
                          </tr>
                      </thead>

                      <tbody>

                          <?php if (!empty($users)): ?>
                              <?php $i = 1; ?>

                              <?php foreach ($users as $user): ?>
                                  <?php
                                  $userIsDeveloper = in_array(
                                      (int) $user['user_id'],
                                      $developerUserIds,
                                      true
                                  );
                                  ?>
                                  <tr>
                                      <td><?= $i++ ?></td>

                                      <td><?= esc($user['full_name'] ?? '') ?></td>

                                      <td><?= esc($user['email'] ?? '') ?></td>

                                      <td><?= esc($user['mobile'] ?? '') ?></td>

                                      <td><?= esc($user['role_name'] ?? 'No Role') ?></td>

                                      <td>
                                          <?php
                                          $userModuleList = $userModules[$user['user_id']] ?? [];
                                          ?>

                                          <?php if (!empty($userModuleList)): ?>
                                              <?php foreach (array_unique($userModuleList) as $moduleName): ?>
                                                  <span class="badge badge-primary">
                                                      <?= esc($moduleName) ?>
                                                  </span>
                                              <?php endforeach; ?>
                                          <?php else: ?>
                                              <span class="text-muted">No permissions</span>
                                          <?php endif; ?>
                                      </td>

                                      <td><?= esc($user['address'] ?? '') ?></td>

                                    <td>
                                          <?php if (
                                              ($canEditUser || $canManageUserOverrides)
                                              && (!$userIsDeveloper || $isDeveloper)
                                          ): ?>
                                              <a href="<?= base_url('edit_user/' . $user['user_id']) ?>"
                                                 class="btn btn-sm btn-primary">
                                                  <i class="fa fa-edit"></i> Edit
                                              </a>
                                          <?php endif; ?>

                                          <?php if ($canDeleteUser && (!$userIsDeveloper || $isDeveloper)): ?>
                                              <form action="<?= base_url('delete_user/' . $user['user_id']) ?>"
                                                    method="post"
                                                    style="display:inline;"
                                                    onsubmit="return confirm('Are you sure you want to delete this user?');">

                                                  <?= csrf_field() ?>

                                                  <button type="submit" class="btn btn-sm btn-danger">
                                                      Delete
                                                  </button>

                                              </form>
                                          <?php endif; ?>
                                      </td>
                                  </tr>
                              <?php endforeach; ?>

                          <?php else: ?>
                              <tr>
                                  <td colspan="8" class="text-center">
                                      No users found.
                                  </td>
                              </tr>
                          <?php endif; ?>

                      </tbody>

                  </table>
              </div>

          </div>
      </div>

      <!-- CREATE USER -->
      <?php
      $showUserForm = old('full_name') !== null || session()->has('validation');
      $selectedRoleId = (string) (old('role_id') ?? $selectedRole ?? '');
      ?>
      <div id="userFormPanel"
           class="panel panel-inverse"
           style="<?= $showUserForm ? '' : 'display:none;' ?>">
          <div class="panel-heading">
              <h4 class="panel-title">Create / Edit User</h4>
          </div>

          <div class="panel-body">

              <form method="post" action="<?= base_url('save_user') ?>">
                  <?= csrf_field() ?>

                  <div class="row">

                     <div class="col-md-4 mb-3">
    <label>Full Name</label>
    <input type="text"
           name="full_name"
           class="form-control"
           value="<?= esc(old('full_name') ?? '') ?>"
           placeholder="Enter full name"
           required>
</div>

                      <div class="col-md-4 mb-3">
                          <label>Email</label>
  <input type="email" name="email"
        class="form-control"
        value=""
        placeholder="Enter email"
        autocomplete="off"
        required>
                      </div>

                      <div class="col-md-4 mb-3">
                          <label>Mobile</label>
                          <input type="text" name="mobile"
                                class="form-control"
                                value="<?= esc(old('mobile') ?? '') ?>"
                                placeholder="Enter mobile number" required>
                      </div>

                      <div class="col-md-4 mb-3">
                          <label>Password</label>
  <input type="password" name="password"
        class="form-control"
        placeholder="Enter password"
        autocomplete="new-password"
        required>
                      </div>

                      <div class="col-md-4 mb-3">
                          <label>Select Role</label>

  <select name="role_id" id="role_id"
          class="form-control"
          onchange="loadRolePermissions(this.value)">

                              <option value="">-- Select Role --</option>

                              <?php foreach ($roles as $role): ?>
                                  <option value="<?= $role['role_id'] ?>"
                                      <?= $selectedRoleId === (string) $role['role_id'] ? 'selected' : '' ?>>
                                      <?= esc($role['role_name']) ?>
                                  </option>
                              <?php endforeach; ?>

                          </select>
                      </div>

                      <div class="col-md-4 mb-3">
                          <label>Address</label>
                          <textarea name="address" class="form-control"
                                    rows="2"
                                    placeholder="Enter address"><?= esc(old('address') ?? '') ?></textarea>
                      </div>

                  </div>

                  <?php if ($canManageUserOverrides): ?>
                  <hr>

                  <!-- PERMISSIONS -->
                  <div id="permissionsSection"
                       style="<?= $selectedRoleId !== '' ? '' : 'display:none;' ?>">
                  <div class="mb-3 d-flex align-items-center flex-wrap">
                      <strong>Permissions</strong>

                      <div class="ml-3 d-flex align-items-center flex-wrap" style="margin-left:12px;">
                          <label style="margin:0 10px 0 0; white-space:nowrap;">
                              <input type="checkbox"
                                     id="select-all-permissions"
                                     aria-label="Select all permissions"
                                     style="margin-right:4px; vertical-align:middle;"
                                     onchange="setAllPermissions(this.checked)">
                              Select all permissions
                          </label>
                          <button type="button"
                                  class="btn btn-sm btn-outline-danger"
                                  style="margin-right:8px;"
                                  onclick="setAllPermissions(false)">
                              Clear permissions
                          </button>
                          <button type="button"
                                  id="toggle-all-groups"
                                  class="btn btn-sm btn-outline-secondary"
                                  onclick="toggleAllGroups()">
                              Expand all groups
                          </button>
                      </div>
                  </div>

                  <?php
                  $moduleMap = [];

                  foreach ($modules as $module) {
                      $moduleMap[$module['module_id']] = $module;
                  }

                  $getModulePath = function ($module) use (&$getModulePath, $moduleMap) {
                      $path = [$module['module_name']];
                      $parentId = $module['parent_id'];

                      while (!empty($parentId) && isset($moduleMap[$parentId])) {
                          $parent = $moduleMap[$parentId];
                          array_unshift($path, $parent['module_name']);
                          $parentId = $parent['parent_id'];
                      }

                      return implode(' > ', $path);
                  };

                  $permissionMap = [];

                  foreach ($permissions as $permission) {
                      $permissionMap[$permission['module_id']][$permission['action_name']] =
                          $permission['permission_id'];
                  }
                  
$groupedModules = [];
$feesReportChildren = [];
$reportPageChildren = [];

// Collect direct children of Fees Report.
foreach ($modules as $module) {
    $parentId = (int) ($module['parent_id'] ?? 0);

    if (
        isset($moduleMap[$parentId]) &&
        ($moduleMap[$parentId]['module_key'] ?? '') === 'fees_report' &&
        isset($permissionMap[$module['module_id']])
    ) {
        $feesReportChildren[] = $module;
    }

    // Collect 8 report pages under Report.
    if (
        isset($moduleMap[$parentId]) &&
        ($moduleMap[$parentId]['module_key'] ?? '') === 'fees_report_page' &&
        isset($permissionMap[$module['module_id']])
    ) {
        $reportPageChildren[] = $module;
    }
}

// Group route-based modules under their top-level module.
foreach ($modules as $module) {
    if (
        ($module['module_key'] ?? '') === 'dashboard' ||
        empty($module['route'])
    ) {
        continue;
    }

    $moduleId = (int) $module['module_id'];
    $parentId = (int) ($module['parent_id'] ?? 0);
    $rootId = $moduleId;

    while ($parentId > 0 && isset($moduleMap[$parentId])) {
        $rootId = $parentId;
        $parentId = (int) ($moduleMap[$parentId]['parent_id'] ?? 0);
    }

    $groupName = $moduleMap[$rootId]['module_name'];
    $groupedModules[$groupName][] = $module;
}

// Within each top-level group, keep pages of the same branch together.
// Example: all Admission pages, then Fees pages, then Student Certificates pages.
foreach ($groupedModules as $groupName => $groupModules) {
    $branchGroups = [];

    foreach ($groupModules as $module) {
        $branchId = (int) $module['module_id'];
        $parentId = (int) ($module['parent_id'] ?? 0);

        while (
            $parentId > 0 &&
            isset($moduleMap[$parentId]) &&
            (int) ($moduleMap[$parentId]['parent_id'] ?? 0) !== 0
        ) {
            $branchId = $parentId;
            $parentId = (int) ($moduleMap[$parentId]['parent_id'] ?? 0);
        }

        $branchGroups[$branchId][] = $module;
    }

    $groupedModules[$groupName] = $branchGroups;
}


                  ?>

                  <!-- DASHBOARD -->
                  <div class="table-responsive mb-2">
                      <table class="table table-bordered mb-0">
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
                              <?php foreach ($modules as $module): ?>
                                  <?php if (($module['module_key'] ?? '') === 'dashboard'): ?>
                                      <tr>
                                          <td><?= esc($module['module_name']) ?></td>
                                          <?php foreach (['view', 'add', 'edit', 'delete'] as $action): ?>
                                              <td class="text-center">
                                                  <?php if (isset($permissionMap[$module['module_id']][$action])): ?>
                                                      <?php $permissionId = (int) $permissionMap[$module['module_id']][$action]; ?>
                                                      <input type="hidden" name="permission_ids[]" value="<?= $permissionId ?>">
                                                      <input type="hidden" name="permissions[]" value="<?= $permissionId ?>">
                                                      <input type="checkbox"
                                                             class="dashboard-permission-locked"
                                                             value="<?= $permissionId ?>"
                                                             checked
                                                             disabled
                                                             aria-label="<?= esc($module['module_name'] . ' ' . ucfirst($action), 'attr') ?>">
                                                  <?php else: ?>
                                                      -
                                                  <?php endif; ?>
                                              </td>
                                          <?php endforeach; ?>
                                      </tr>
                                  <?php endif; ?>
                              <?php endforeach; ?>
                          </tbody>
                      </table>
                  </div>

                  <!-- MODULE GROUPS -->
                  <?php foreach ($groupedModules as $groupName => $groupModules): ?>
                      <div class="panel panel-default permission-group mb-2">
                          <div class="panel-heading" style="cursor:pointer" onclick="togglePermissionGroup(this)">
                              <i class="fa fa-folder text-warning"></i>
                              <strong><?= esc($groupName) ?></strong>
                              <span class="pull-right">
                                  <label style="font-weight:normal; margin:0 4px 0 8px; white-space:nowrap;"
                                         onclick="event.stopPropagation()">
                                      <input type="checkbox"
                                             class="group-select-all"
                                             aria-label="Select all permissions for <?= esc($groupName, 'attr') ?>"
                                             style="margin-right:4px; vertical-align:middle;"
                                             onchange="selectPermissionGroup(this)">
                                      Select all
                                  </label>
                                  &nbsp;
                                  <i class="fa fa-chevron-down group-arrow"></i>
                              </span>
                          </div>

                          <div class="panel-body group-content" style="display:none;padding:0">
                              <div class="table-responsive">
                                  <table class="table table-bordered table-striped mb-0">
                                      <thead>
                                          <tr>
                                              <th>Module / Page</th>
                                              <?php foreach (['view' => 'View', 'add' => 'Add', 'edit' => 'Edit', 'delete' => 'Delete'] as $action => $label): ?>
                                                  <th class="text-center">
                                                      <label style="white-space:nowrap;margin:0;">
                                                          <input type="checkbox"
                                                                 class="action-select-all"
                                                                 data-action="<?= $action ?>"
                                                                 aria-label="Select all <?= esc($label, 'attr') ?> permissions in this group"
                                                                 style="margin-right:4px;vertical-align:middle;"
                                                                 onchange="selectPermissionAction(this)">
                                                          <?= $label ?>
                                                      </label>
                                                  </th>
                                              <?php endforeach; ?>
                                          </tr>
                                      </thead>
                                      <tbody>
                                          <?php foreach ($groupModules as $branchModules): ?>
                                              <?php foreach ($branchModules as $module): ?>
                                                  <?php
                                                     $rowsToRender = [$module];

if (($module['module_key'] ?? '') === 'fees_report') {
    $rowsToRender = array_merge(
        $rowsToRender,
        $feesReportChildren,
        $reportPageChildren
    );
}
                                                  ?>
                                                  <?php foreach ($rowsToRender as $rowModule): ?>
                                                      <tr>
                                                          <td><?= esc($getModulePath($rowModule)) ?></td>
                                                          <?php foreach (['view', 'add', 'edit', 'delete'] as $action): ?>
                                                              <td class="text-center">
                                                                  <?php if (isset($permissionMap[$rowModule['module_id']][$action])): ?>
                                                                      <?php $permissionId = (int) $permissionMap[$rowModule['module_id']][$action]; ?>
                                                                      <input type="hidden" name="permission_ids[]" value="<?= $permissionId ?>">
                                                                      <input type="checkbox" class="role-permission" data-action="<?= $action ?>" name="permissions[]" value="<?= $permissionId ?>"
                                                                          <?= in_array($permissionId, $assignedPermissions, true) ? 'checked' : '' ?>>
                                                                  <?php else: ?>
                                                                      -
                                                                  <?php endif; ?>
                                                              </td>
                                                          <?php endforeach; ?>
                                                      </tr>
                                                  <?php endforeach; ?>
                                              <?php endforeach; ?>
                                          <?php endforeach; ?>
                                      </tbody>
                                  </table>
                              </div>
                          </div>
                      </div>
                  <?php endforeach; ?>

                  </div>
                  <?php else: ?>
                      <div class="alert alert-info">
                          Individual permission overrides can only be assigned by a Developer.
                      </div>
                  <?php endif; ?>

                  <div class="mt-3">
                      <?php if ($canAddUser): ?>
                          <button type="submit" class="btn btn-success">
                              Create User
                          </button>
                      <?php endif; ?>

                      <button type="button"
                              class="btn btn-danger"
                              onclick="hideCreateUserForm()">
                          Cancel
                      </button>
                  </div>

              </form>

          </div>
      </div>

  </div>

  <script>
  function setAllPermissions(checked) {
      document.querySelectorAll('.role-permission').forEach(function(box) {
          box.checked = checked;
      });
      updatePermissionSelectionControls();
  }

function showCreateUserForm() {
    const formPanel = document.getElementById('userFormPanel');
    formPanel.style.display = 'block';
    formPanel.scrollIntoView({ behavior: 'smooth' });
}

function hideCreateUserForm() {
    document.getElementById('userFormPanel').style.display = 'none';
}

  function updatePermissionSelectionControls() {
      const allBoxes = Array.from(document.querySelectorAll('.role-permission'));
      const checkedCount = allBoxes.filter(function(box) {
          return box.checked;
      }).length;
      const selectAll = document.getElementById('select-all-permissions');

      if (selectAll) {
          selectAll.checked = allBoxes.length > 0 && checkedCount === allBoxes.length;
          selectAll.indeterminate = checkedCount > 0 && checkedCount < allBoxes.length;
      }

      document.querySelectorAll('.permission-group').forEach(function(group) {
          const boxes = Array.from(group.querySelectorAll('.role-permission'));
          const selectedCount = boxes.filter(function(box) {
              return box.checked;
          }).length;
          const groupSelectAll = group.querySelector('.group-select-all');

          if (groupSelectAll) {
              groupSelectAll.checked = boxes.length > 0 && selectedCount === boxes.length;
              groupSelectAll.indeterminate = selectedCount > 0 && selectedCount < boxes.length;
          }

          group.querySelectorAll('.action-select-all').forEach(function(actionSelectAll) {
              const actionBoxes = boxes.filter(function(box) {
                  return box.dataset.action === actionSelectAll.dataset.action;
              });
              const actionSelectedCount = actionBoxes.filter(function(box) {
                  return box.checked;
              }).length;

              actionSelectAll.checked = actionBoxes.length > 0 && actionSelectedCount === actionBoxes.length;
              actionSelectAll.indeterminate = actionSelectedCount > 0 && actionSelectedCount < actionBoxes.length;
          });
      });
  }

  function selectPermissionAction(checkbox) {
      const group = checkbox.closest('.permission-group');
      const action = checkbox.dataset.action;

      group.querySelectorAll('.role-permission').forEach(function(box) {
          if (box.dataset.action === action) {
              box.checked = checkbox.checked;
          }
      });
      updatePermissionSelectionControls();
  }

  function selectPermissionGroup(checkbox) {
      const group = checkbox.closest('.permission-group');
      group.querySelectorAll('.role-permission').forEach(function(box) {
          box.checked = checkbox.checked;
      });
      updatePermissionSelectionControls();
  }

  function togglePermissionGroup(heading) {
      const content = heading.nextElementSibling;
      const arrow = heading.querySelector('.group-arrow');
      const isHidden = content.style.display === 'none';
      content.style.display = isHidden ? 'block' : 'none';
      if (arrow) {
          arrow.classList.toggle('fa-chevron-down', !isHidden);
          arrow.classList.toggle('fa-chevron-up', isHidden);
      }
      updateExpandAllButton();
  }

  function updateExpandAllButton() {
      const groups = Array.from(document.querySelectorAll('.permission-group'));
      const button = document.getElementById('toggle-all-groups');
      if (!button) {
          return;
      }

      const allExpanded = groups.length > 0 && groups.every(function(group) {
          return group.querySelector('.group-content').style.display !== 'none';
      });
      button.textContent = allExpanded ? 'Collapse all groups' : 'Expand all groups';
  }

  function toggleAllGroups() {
      const groups = document.querySelectorAll('.permission-group');
      const shouldExpand = Array.from(groups).some(function(group) {
          return group.querySelector('.group-content').style.display === 'none';
      });
      groups.forEach(function(group) {
          group.querySelector('.group-content').style.display = shouldExpand ? 'block' : 'none';
          const arrow = group.querySelector('.group-arrow');
          if (arrow) {
              arrow.classList.toggle('fa-chevron-down', !shouldExpand);
              arrow.classList.toggle('fa-chevron-up', shouldExpand);
          }
      });
      updateExpandAllButton();
  }

  function loadRolePermissions(roleId) {
      const permissionsSection = document.getElementById('permissionsSection');

      if (permissionsSection) {
          permissionsSection.style.display = roleId ? 'block' : 'none';
      }

      document.querySelectorAll('.role-permission').forEach(function(box) {
          box.checked = false;
      });
      updatePermissionSelectionControls();
      if (!roleId) return;

      fetch("<?= base_url('get_role_permissions') ?>?role_id=" + encodeURIComponent(roleId))
          .then(function(response) {
              if (!response.ok) throw new Error('Request failed');
              return response.json();
          })
          .then(function(permissionIds) {
              const selectedIds = permissionIds.map(function(id) { return parseInt(id, 10); });
              document.querySelectorAll('.role-permission').forEach(function(box) {
                  box.checked = selectedIds.includes(parseInt(box.value, 10));
              });
              updatePermissionSelectionControls();
          })
          .catch(function(error) {
              console.error('Permission loading error:', error);
          });
  }

  document.querySelectorAll('.role-permission').forEach(function(box) {
      box.addEventListener('change', updatePermissionSelectionControls);
  });
  loadRolePermissions(document.getElementById('role_id')?.value || '');
  updatePermissionSelectionControls();
  updateExpandAllButton();
  </script>

  <?= $this->endSection() ?>
