[Setup]
AppId={{AB0A0410-4B88-4EF0-9271-0A8F4BB08720}
AppName=Atualização de tela cheia - La Salteñita
AppVersion=1.0.4
DefaultDirName={localappdata}\LaSaltenita
DisableDirPage=yes
PrivilegesRequired=lowest
Uninstallable=no
AppMutex=Local\LaSaltenitaPDV
OutputBaseFilename=Atualizar-La-Saltenita-Tela-Cheia
WizardStyle=modern

[Files]
Source: "Iniciar.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "..\..\resources\views\navigation.blade.php"; DestDir: "{app}\app\resources\views"; Flags: ignoreversion
Source: "..\..\public\css\app.css"; DestDir: "{app}\app\public\css"; Flags: ignoreversion
Source: "..\..\public\js\fullscreen.js"; DestDir: "{app}\app\public\js"; Flags: ignoreversion

[Code]
function InitializeSetup(): Boolean;
begin
  Result := FileExists(ExpandConstant('{localappdata}\LaSaltenita\app\artisan'));
  if not Result then
    MsgBox('Instale La Salteñita antes de aplicar esta atualização.', mbError, MB_OK);
end;
