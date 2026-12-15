[Setup]
AppId={{4F9D2D7C-63D1-4E68-94D3-3B2100F0E851}
AppName=Atualização La Salteñita
AppVersion=1.0.3
DefaultDirName={localappdata}\LaSaltenita
DisableDirPage=yes
PrivilegesRequired=lowest
Uninstallable=no
AppMutex=Local\LaSaltenitaPDV
OutputBaseFilename=Atualizar-La-Saltenita-Inicializacao
WizardStyle=modern

[Files]
Source: "Iniciar.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "..\..\app\Http\Controllers\SaleController.php"; DestDir: "{app}\app\Http\Controllers"; Flags: ignoreversion
Source: "..\..\app\Http\Controllers\SaleHistoryController.php"; DestDir: "{app}\app\Http\Controllers"; Flags: ignoreversion
Source: "..\..\app\Http\Controllers\FinancialReportController.php"; DestDir: "{app}\app\Http\Controllers"; Flags: ignoreversion
Source: "..\..\app\Http\Controllers\ProductSalesReportController.php"; DestDir: "{app}\app\Http\Controllers"; Flags: ignoreversion
Source: "..\..\app\Http\Controllers\CashMovementReportController.php"; DestDir: "{app}\app\Http\Controllers"; Flags: ignoreversion
Source: "..\..\app\Http\Controllers\CashFlowReportController.php"; DestDir: "{app}\app\Http\Controllers"; Flags: ignoreversion
Source: "..\..\app\Http\Requests\FinalizeSaleRequest.php"; DestDir: "{app}\app\Http\Requests"; Flags: ignoreversion
Source: "..\..\app\Services\SaleService.php"; DestDir: "{app}\app\Services"; Flags: ignoreversion
Source: "..\..\database\migrations\2026_12_15_215932_add_sold_at_to_sales_table.php"; DestDir: "{app}\app\database\migrations"; Flags: ignoreversion
Source: "..\..\resources\views\sales\index.blade.php"; DestDir: "{app}\app\resources\views\sales"; Flags: ignoreversion
Source: "..\..\resources\views\sales\payment-modal.blade.php"; DestDir: "{app}\app\resources\views\sales"; Flags: ignoreversion
Source: "..\..\resources\views\sales\history.blade.php"; DestDir: "{app}\app\resources\views\sales"; Flags: ignoreversion
Source: "..\..\resources\views\sales\history-detail.blade.php"; DestDir: "{app}\app\resources\views\sales"; Flags: ignoreversion
Source: "..\..\public\css\app.css"; DestDir: "{app}\app\public\css"; Flags: ignoreversion
Source: "..\..\public\js\sale.js"; DestDir: "{app}\app\public\js"; Flags: ignoreversion
Source: "..\..\public\favicon.ico"; DestDir: "{app}\app\public"; Flags: ignoreversion

[Code]
function InitializeSetup(): Boolean;
begin
  Result := FileExists(ExpandConstant('{localappdata}\LaSaltenita\app\artisan'));
  if not Result then
    MsgBox('Instale La Salteñita antes de aplicar esta atualização.', mbError, MB_OK);
end;
