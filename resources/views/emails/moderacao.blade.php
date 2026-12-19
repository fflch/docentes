{{-- E-mail ao docente sobre a desativação ou a reativação do site (App\Mail\AvisoModeracao) --}}
<!DOCTYPE html>
<html lang="pt-BR">
<body style="font-family: Arial, sans-serif; color: #24272b; line-height: 1.5; max-width: 600px">
  <p>Olá, {{ $nome }}.</p>

  @if ($tipo === 'desativacao')
    <p>Seu site no portal {{ config('app.name') }} foi <strong>desativado</strong> pela administração, em todos os idiomas.
      As páginas, imagens e arquivos continuam guardados, mas não aparecem para ninguém. Você ainda pode entrar no portal e corrigir
      o conteúdo; depois, fale com a administração para reativá-lo.</p>
  @else
    <p>Seu site no portal {{ config('app.name') }} foi <strong>reativado</strong> e está no ar de novo.</p>
  @endif

  @if ($motivo)
    <p><strong>Motivo:</strong></p>
    <blockquote style="margin: 0 0 1rem; padding: .75rem 1rem; border-left: 4px solid #062b6f; background: #eef2fa">{!! nl2br(e($motivo)) !!}</blockquote>
  @endif

  <p><a href="{{ route('home') }}">{{ route('home') }}</a></p>
  <p style="color: #5d6a85; font-size: 13px">Esta mensagem foi enviada automaticamente. Dúvidas: responda à administração.</p>
</body>
</html>
