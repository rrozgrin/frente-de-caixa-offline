[Setup]
AppId={{75CB4050-15A8-4900-9EC3-276056F98432}
AppName=Atualização La Salteñita
AppVersion=1.0.1
DefaultDirName={localappdata}\LaSaltenita
DisableDirPage=yes
PrivilegesRequired=lowest
Uninstallable=no
AppMutex=Local\LaSaltenitaPDV
OutputBaseFilename=Atualizar-La-Saltenita-Bandeja
WizardStyle=modern

[Files]
Source: "Iniciar.ps1"; DestDir: "{app}"; Flags: ignoreversion
Source: "la-saltenita.ico"; DestDir: "{app}"; Flags: ignoreversion
Source: "la-saltenita.ico"; DestDir: "{app}"; DestName: "la-saltenita-atalho.ico"; Flags: ignoreversion

[Icons]
Name: "{autoprograms}\La Salteñita"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File ""{app}\Iniciar.ps1"""; WorkingDir: "{app}"; IconFilename: "{app}\la-saltenita-atalho.ico"
Name: "{autodesktop}\La Salteñita"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File ""{app}\Iniciar.ps1"""; WorkingDir: "{app}"; IconFilename: "{app}\la-saltenita-atalho.ico"

[Code]
function InitializeSetup(): Boolean;
begin
  Result := FileExists(ExpandConstant('{localappdata}\LaSaltenita\app\artisan'));
  if not Result then
    MsgBox('Instale La Salteñita antes de aplicar esta atualização.', mbError, MB_OK);
end;
