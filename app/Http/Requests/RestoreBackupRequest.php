<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RestoreBackupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['backup' => ['required', 'file'], 'confirm' => ['accepted']];
    }

    public function messages(): array
    {
        return ['backup.required' => 'Selecione um arquivo de backup.', 'backup.file' => 'O upload do backup falhou.', 'confirm.accepted' => 'Confirme que deseja substituir os dados atuais.'];
    }
}
