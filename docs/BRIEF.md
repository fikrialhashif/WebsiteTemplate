1. The template need to have RBAC, role access like previous template you guys have done.

2. The template css or design need to use design system and reusable component to minimize lines of code and for ease of maintain.

3. The template must have a module to change the theme of the system, it could be the main color, secondary color, buttons, or any other part that is produced from the design system from step 2.  It also need to have dark mode. the setting can have three option, dark, light and follow the system.

4. The template must have a setting to turning off and on email notification, the setting must have two option to turn it off/on on entire system or on certain module only.

5. This is a basic template that covers basic functionality, this template will be used for any projects in the future.

6. The template has a full database backup feature.

7. The template has activity logs. it stores who, what, how, when, where, and it stores IP address too, it stores before and after data if a data is altered(changed).

8. The template has a 2-step verification feature(Google authenticator is the most commonly used)

9. The template must install basic css or library or dependencies that will be used in the future project, for example, statistics module later will need library from third party. just install it.

10. The template has wizard or go-live checklist to staging(development) and production environment.

11. The template login requires captcha that has setting to turning it off.

12. Every upload file in the system need to be encrypted, the stored value in the database and the uploaded file too. Store the key in the local repo  only, never push to staging(development) or production environment.

13. The template has setting to turn on the maintenance mode, if maintenance mode is turned on. everytime system accessed(exluding the login page and only superadmin can login. login attempt by non-superadmin user will be blocked. If this setting turned on the system will display a page that says the system is under maintenance.

14. The template has setting to change the .env configuration, for example. .env store database credential like username, pass, database name, smtp setting. this setting can be altered from the system itself, it has it own module. so the AI coder does not have to open the code and can alter the value from this system. (make sure it has revert/rollback/undo mode. in case the configuration is break)

15. Setting for failure login attempts. so if login attempts exceed the setting, the account won't be able to login for X minutes(dynamic setting).

16. There is Menu order setting in the system.

17. There is Logo and system name setting. 

18. Forget password feature(this require mail server)

19. Basic master data the most important one is user table.

20. A feature that display every session, it stores when last signed in, what browser and what is the OS, the IP address, how many active session and how many failed login attempts.
