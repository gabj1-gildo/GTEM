<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Código de Segurança - GTEM</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f1f5f9; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f1f5f9; padding: 30px 15px;">
        <tr>
            <td align="center">
                <!-- Container Principal -->
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 580px; background-color: #ffffff; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -1px rgba(0, 0, 0, 0.03); border: 1px solid #e2e8f0;">
                    
                    <!-- Barra Superior Gradiente Institucional -->
                    <tr>
                        <td style="height: 4px; background: linear-gradient(90deg, #f59e0b 0%, #10b981 50%, #0284c7 100%);"></td>
                    </tr>

                    <!-- Cabeçalho Navy Nobre -->
                    <tr>
                        <td style="background-color: #0F2942; padding: 25px 30px; text-align: left;">
                            <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%">
                                <tr>
                                    <td>
                                        <div style="font-size: 20px; font-weight: 900; letter-spacing: 1.5px; color: #ffffff; margin: 0;">
                                            GTEM <span style="background-color: rgba(245, 158, 11, 0.2); border: 1px solid rgba(245, 158, 11, 0.4); border-radius: 4px; font-size: 11px; padding: 2px 6px; color: #fbbf24; font-weight: bold; letter-spacing: 0.5px; vertical-align: middle;">2FA</span>
                                        </div>
                                        <div style="font-size: 11px; color: #cbd5e1; margin-top: 3px;">
                                            Sistema de Gestão do Transporte Escolar Municipal
                                        </div>
                                        <div style="font-size: 10px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.5px; margin-top: 2px;">
                                            Prefeitura Municipal de Pirapora • SEMED
                                        </div>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- Corpo da Mensagem -->
                    <tr>
                        <td style="padding: 35px 30px;">
                            <h1 style="font-size: 18px; font-weight: 700; color: #0f172a; margin: 0 0 15px 0;">
                                Olá, {{ $userName }}!
                            </h1>
                            <p style="font-size: 14px; line-height: 1.6; color: #475569; margin: 0 0 25px 0;">
                                Foi solicitada a autenticação na sua conta de operador do sistema GTEM. Para confirmar sua identidade e liberar o acesso, utilize o código de segurança temporário abaixo:
                            </p>

                            <!-- Caixa do Código OTP -->
                            <div style="background-color: #f8fafc; border: 2px dashed #0F2942; border-radius: 10px; padding: 20px; text-align: center; margin: 0 0 25px 0;">
                                <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; color: #64748b; margin-bottom: 8px;">
                                    Código de Verificação em Dois Fatores
                                </div>
                                <div style="font-family: 'Courier New', Courier, monospace; font-size: 34px; font-weight: 900; letter-spacing: 8px; color: #0F2942;">
                                    {{ $code }}
                                </div>
                                <div style="font-size: 12px; color: #ef4444; font-weight: 600; margin-top: 8px;">
                                    ⏱ Válido por {{ $validMinutes }} minutos
                                </div>
                            </div>

                            <!-- Informações de Segurança -->
                            <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f1f5f9; border-radius: 8px; padding: 12px 15px; margin-bottom: 25px; font-size: 12px; color: #475569;">
                                <tr>
                                    <td style="padding: 4px 0;"><strong>Destinatário:</strong> {{ $userEmail }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 4px 0;"><strong>Endereço de IP:</strong> {{ $ipAddress }}</td>
                                </tr>
                                <tr>
                                    <td style="padding: 4px 0;"><strong>Data / Hora:</strong> {{ now()->setTimezone('America/Sao_Paulo')->format('d/m/Y H:i:s') }}</td>
                                </tr>
                            </table>

                            <!-- Alerta de Segurança -->
                            <div style="border-left: 4px solid #f59e0b; background-color: #fffbeb; padding: 12px 15px; border-radius: 4px; font-size: 12px; line-height: 1.5; color: #92400e;">
                                <strong>Aviso de Segurança:</strong> Nunca compartilhe este código com terceiros. A equipe da SEMED jamais solicitará este número por telefone ou mensagem. Se você não solicitou este acesso, alguém pode ter descoberto sua senha — altere suas credenciais imediatamente.
                            </div>
                        </td>
                    </tr>

                    <!-- Rodapé Institucional -->
                    <tr>
                        <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 20px 30px; text-align: center; font-size: 11px; color: #64748b; line-height: 1.5;">
                            <div><strong>Prefeitura Municipal de Pirapora • Secretaria Municipal de Educação (SEMED)</strong></div>
                            <div style="margin-top: 3px;">Rua Antônio Nascimento, 274 - Centro, Pirapora - MG</div>
                            <div style="margin-top: 6px; color: #94a3b8;">
                                GTEM • Gestão do Transporte Escolar • Em parceria com IFNMG - Campus Pirapora
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>

