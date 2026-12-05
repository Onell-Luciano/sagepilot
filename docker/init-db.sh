#!/bin/bash
# Initialisation de SAGE_DEMO : attend SQL Server, puis joue les scripts sql/.
#  - Base absente (ou RESET_DB=1) : tous les scripts, dans l'ordre.
#  - Base présente : seulement les scripts rejouables (vues, procédures,
#    triggers, sécurité), numérotés 10 et plus. Les données ne bougent pas.
set -euo pipefail
SQLCMD=/opt/mssql-tools18/bin/sqlcmd
# -b : arrêt à la première erreur ; -I : QUOTED_IDENTIFIER ON (colonnes calculées, index filtrés)
OPTS=(-S db -U sa -P "$MSSQL_SA_PASSWORD" -C -b -I
      -v APP_PASSWORD="$SAGEPILOT_APP_PASSWORD" ADMIN_PASSWORD="$SAGEPILOT_ADMIN_PASSWORD"
         BI_PASSWORD="$SAGEPILOT_BI_PASSWORD" CERT_PASSWORD="$SAGEPILOT_CERT_PASSWORD")

echo "Attente de SQL Server…"
for _ in $(seq 1 60); do
  "$SQLCMD" "${OPTS[@]}" -Q "SELECT 1" > /dev/null 2>&1 && break
  sleep 2
done

if [ "${RESET_DB:-0}" = "1" ]; then
  echo "RESET_DB=1 : suppression de SAGE_DEMO et SAGE_DEMO_TEST"
  "$SQLCMD" "${OPTS[@]}" -Q "
    IF DB_ID('SAGE_DEMO') IS NOT NULL BEGIN ALTER DATABASE SAGE_DEMO SET SINGLE_USER WITH ROLLBACK IMMEDIATE; DROP DATABASE SAGE_DEMO; END;
    IF DB_ID('SAGE_DEMO_TEST') IS NOT NULL BEGIN ALTER DATABASE SAGE_DEMO_TEST SET SINGLE_USER WITH ROLLBACK IMMEDIATE; DROP DATABASE SAGE_DEMO_TEST; END;
    EXEC msdb.dbo.sp_delete_database_backuphistory @database_name = N'SAGE_DEMO';
    EXEC msdb.dbo.sp_delete_database_backuphistory @database_name = N'SAGE_DEMO_TEST';"
fi

EXISTE=$("$SQLCMD" "${OPTS[@]}" -h -1 -W -Q "SET NOCOUNT ON; SELECT CASE WHEN DB_ID('SAGE_DEMO') IS NULL THEN 0 ELSE 1 END" | tr -d '[:space:]')

for f in /sql/[0-9][0-9]_*.sql; do
  num=$(basename "$f" | cut -c1-2)
  if [ "$EXISTE" = "1" ] && [ "$((10#$num))" -lt 10 ]; then continue; fi
  echo "→ $(basename "$f")"
  "$SQLCMD" "${OPTS[@]}" -i "$f"
done
echo "SAGE_DEMO prête."
