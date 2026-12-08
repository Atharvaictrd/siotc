| Table Name | Description | Purpose / Relationship |
|---|---|---|
| `modules` | App ke pages/sections, jaise Enquiry, Student Search, Fees Report. | Ek module ki multiple permissions ho sakti hain. |
| `permissions` | Page par allowed actions, jaise View, Add, Edit, Delete. | Har permission ek `module_id` se judi hoti hai. |
| `roles` | Role ke naam, jaise Principal, Teacher, Accountant. | Roles ko permissions `role_permissions` ke through milti hain. |
| `role_permissions` | Role aur permission ke beech linking table. | Ismein `role_id` aur `permission_id` hote hain. |
| `user` | User account details, jaise naam, email, password, etc. | User ko role `user_roles` ke through milta hai. |
| `user_roles` | User aur role ke beech linking table. | Ismein `user_id` aur `role_id` hote hain. |
| `user_permissions` | Kisi particular user ke individual permissions ko override karna. | Ismein `user_id`, `permission_id`, `permission_status` hote hain. |
| `user_custom_menus` | Kisi user ke custom sidebar menu links. | Ismein `user_id`, menu name, route, parent menu, etc. hote hain. |
| `user_perm` | Purane permission system ke flags. | Jaise ADMISSION, FEES, USER_MANAGEMENT. Yeh naye RBAC system ke `user_permissions` se alag hai. |