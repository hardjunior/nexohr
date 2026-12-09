# Design — ausencias-e-ferias

- `AbsenceOrchestrator` calcula dias úteis conforme `company_settings` (`work_mon..work_sun`, `holidays_as_working_days`) e `holidays`, persiste em `absences` e gera o Mapa de Férias imprimível.
