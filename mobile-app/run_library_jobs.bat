@echo off
setlocal
set "PHP_EXE=%~dp0..\..\php\php.exe"
if not exist "%PHP_EXE%" (
  echo PHP executable not found at "%PHP_EXE%".
  exit /b 1
)
"%PHP_EXE%" "%~dp0check_overdues.php" >> "%~dp0database\library-jobs.log" 2>&1
if errorlevel 1 exit /b 1
"%PHP_EXE%" "%~dp0send_due_reminders.php" >> "%~dp0database\library-jobs.log" 2>&1
if errorlevel 1 exit /b 1
"%PHP_EXE%" "%~dp0process_reservation_holds.php" >> "%~dp0database\library-jobs.log" 2>&1
if errorlevel 1 exit /b 1
"%PHP_EXE%" "%~dp0send_queued_emails.php" >> "%~dp0database\library-jobs.log" 2>&1
if errorlevel 1 exit /b 1
endlocal
