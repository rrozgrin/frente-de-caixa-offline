#ifndef PackageDir
  #error PackageDir deve apontar para a pasta de distribuição.
#endif

[Setup]
AppId={{965C5279-BD74-4C22-9FEA-B45AC794D386}
AppName=La Salteñita
AppVersion=1.0.0
DefaultDirName={localappdata}\LaSaltenita
DisableDirPage=yes
PrivilegesRequired=lowest
OutputDir={#PackageDir}\..
OutputBaseFilename=Instalar-La-Saltenita
Compression=lzma2
SolidCompression=yes
WizardStyle=modern

[Files]
Source: "{#PackageDir}\*"; DestDir: "{app}"; Flags: ignoreversion recursesubdirs createallsubdirs

[Icons]
Name: "{autoprograms}\La Salteñita"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File ""{app}\Iniciar.ps1"""; WorkingDir: "{app}"; IconFilename: "{app}\la-saltenita-atalho.ico"
Name: "{autodesktop}\La Salteñita"; Filename: "{sys}\WindowsPowerShell\v1.0\powershell.exe"; Parameters: "-NoProfile -WindowStyle Hidden -ExecutionPolicy Bypass -File ""{app}\Iniciar.ps1"""; WorkingDir: "{app}"; IconFilename: "{app}\la-saltenita-atalho.ico"

[Code]
function InitializeSetup(): Boolean;
begin
  Result := not FileExists(ExpandConstant('{localappdata}\LaSaltenita\app\artisan'));
  if not Result then
    MsgBox('Já existe uma instalação de La Salteñita. Preserve os dados e utilize o processo de atualização antes de instalar outra versão.', mbError, MB_OK);
end;
