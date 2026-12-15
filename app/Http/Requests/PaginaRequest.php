<?php

namespace App\Http\Requests;

use App\Models\Pagina;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PaginaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // a rota já exige can:configurar-site
    }

    /** Sem endereço informado, usa o título: "Minha página" => minha-pagina */
    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::limit(Str::slug($this->slug ?: $this->titulo), 100, '')]);
    }

    public function rules(): array
    {
        return [
            'titulo' => 'required|string|max:150',
            'slug' => [
                'required', 'string', 'max:100', 'not_in:lattes',
                Rule::unique('paginas')->where('site_id', $this->user()->site()->id)->ignore($this->route('pagina')),
            ],
            'conteudo' => 'nullable|string|max:1000000',
            'lateral' => ['nullable', Rule::in(array_keys(Pagina::LATERAIS))],
        ];
    }

    public function messages(): array
    {
        return [
            'titulo.required' => 'Informe o título da página.',
            'titulo.max' => 'O título pode ter no máximo 150 caracteres.',
            'slug.required' => 'Informe um endereço com letras ou números.',
            'slug.not_in' => 'O endereço "lattes" é usado pela página do seu currículo Lattes.',
            'slug.unique' => 'Você já tem uma página com este endereço.',
            'conteudo.max' => 'O texto da página é grande demais.',
        ];
    }
}
