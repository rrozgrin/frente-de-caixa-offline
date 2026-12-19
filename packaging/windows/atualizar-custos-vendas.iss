[Setup]
AppId={{AA495670-70F6-42B2-AD0D-40E86C61B0B9}
AppName=Atualização de custos de vendas - La Salteñita
AppVersion=1.0.5
DefaultDirName={localappdata}\LaSaltenita
DisableDirPage=yes
PrivilegesRequired=lowest
Uninstallable=no
AppMutex=Local\LaSaltenitaPDV
OutputBaseFilename=Atualizar-La-Saltenita-Custos-Vendas
WizardStyle=modern

[Files]
Source: "Iniciar.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "..\..\app\Http\Controllers\SaleAdjustmentController.php"; DestDir: "{app}\app\Http\Controllers"; Flags: ignoreversion
Source: "..\..\app\Http\Requests\PreviewSaleAdjustmentRequest.php"; DestDir: "{app}\app\Http\Requests"; Flags: ignoreversion
Source: "..\..\app\Services\SaleAdjustmentService.php"; DestDir: "{app}\app\Services"; Flags: ignoreversion
Source: "..\..\routes\web.php"; DestDir: "{app}\app\routes"; Flags: ignoreversion
Source: "..\..\resources\views\navigation.blade.php"; DestDir: "{app}\app\resources\views"; Flags: ignoreversion
Source: "..\..\resources\views\sales\history.blade.php"; DestDir: "{app}\app\resources\views\sales"; Flags: ignoreversion
Source: "..\..\resources\views\sales\adjustments.blade.php"; DestDir: "{app}\app\resources\views\sales"; Flags: ignoreversion
Source: "..\..\resources\views\sales\adjustments-preview.blade.php"; DestDir: "{app}\app\resources\views\sales"; Flags: ignoreversion
Source: "..\..\public\css\app.css"; DestDir: "{app}\app\public\css"; Flags: ignoreversion
Source: "..\..\public\js\fullscreen.js"; DestDir: "{app}\app\public\js"; Flags: ignoreversion

[Code]
function InitializeSetup(): Boolean;
begin
  Result := FileExists(ExpandConstant('{localappdata}\LaSaltenita\app\artisan'));
  if not Result then
    MsgBox('Instale La Salteñita antes de aplicar esta atualização.', mbError, MB_OK);
end;
