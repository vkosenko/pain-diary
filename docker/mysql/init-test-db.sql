-- Test databases (app_test, app_test1, … for parallel runs) for the app user
GRANT ALL PRIVILEGES ON `app\_test%`.* TO 'app'@'%';
