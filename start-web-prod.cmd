@echo off
rem Production website (Next.js) on port 3000, logging to web\next-start.log.
rem Started at logon by the Task Scheduler task \OmaniShop\WebsiteServer.
cd /d "%~dp0web"
"C:\Program Files\nodejs\node.exe" "node_modules\next\dist\bin\next" start -p 3000 > next-start.log 2>&1
