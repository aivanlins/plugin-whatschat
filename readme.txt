=== WhatsChat ===
Contributors: designervip
Tags: whatsapp, chat, leads, contact, button
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 2.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Botão fixo de WhatsApp para WordPress com contatos, formulários por contato, captura de leads, regras de visibilidade e opção de ativar/desativar a exibição no site.

== Description ==

WhatsChat é um plugin completo de botão de WhatsApp para WordPress, desenvolvido para oferecer uma experiência profissional de atendimento, captação de leads e organização de contatos.

Com ele, você pode criar contatos de atendimento, vincular formulários específicos para cada contato, capturar leads no painel do WordPress e personalizar a experiência visual do botão e da caixa de mensagem.

O plugin possui um sistema de licença (FREE/PRO) com validação remota e cache local.

== Principais recursos ==

FREE:
- Botão flutuante de WhatsApp no frontend
- Caixa de chat com lista de contatos
- Textos configuráveis (singular e plural)
- Personalização de cores e estilo do botão
- RGPD/LGPD opcional na caixa do formulário
- Opção FREE para ativar/desativar a exibição do botão no site (Configurações > Geral)
- Captura de leads (quando habilitada no formulário)
- Tela de Leads no WordPress

PRO (quando licenciado):
- Múltiplos contatos
- Múltiplos formulários
- Campos avançados no formulário (incluindo WhatsApp)
- Regras avançadas de visibilidade (por dispositivo e contexto)
- Ocultar contatos offline automaticamente
- Exportação de leads em CSV
- Disponibilidade por contato (dias e horários)
- Classe de ícone personalizada no botão

== Fluxo de funcionamento ==

1. O administrador cria contatos de atendimento
2. O administrador cria formulários
3. Cada contato recebe um formulário específico
4. O administrador escolhe quais contatos aparecem no frontend
5. O visitante abre o botão do WhatsApp
6. Seleciona um contato
7. Preenche o formulário
8. Os dados podem ser salvos como leads no painel
9. O visitante é direcionado ao WhatsApp com a mensagem montada automaticamente

== Tipos de campo suportados ==

- Texto
- E-mail
- Textarea
- WhatsApp (PRO)

== Variáveis disponíveis no modelo de mensagem ==

- {form_fields}
- {siteTitle}
- {siteEmail}
- {currentURL}
- {currentTitle}
- {siteURL}
- {ip}
- {date}

Campos dinâmicos por ID:
- {text_1}
- {email_2}
- {textarea_3}
- {whatsapp_4}

WooCommerce:
- {PRODUCT_START} ... {PRODUCT_END}
- {NOT_PRODUCT_START} ... {NOT_PRODUCT_END}
- {productName}
- {productSlug}
- {productSku}
- {productPrice}
- {productRegularPrice}
- {productSalePrice}
- {productStockStatus}

Condicionais:
- {LOGGEDIN_START} ... {LOGGEDIN_END}
- {NOT_LOGGEDIN_START} ... {NOT_LOGGEDIN_END}

== Painel administrativo ==

O plugin adiciona os seguintes menus ao painel:

- WhatsChat
  - Contatos
  - Formulários
  - Leads
  - Configurações
  - Licença

== Contatos ==

Cada contato pode ter:
- Nome do contato
- Legenda
- Número de WhatsApp
- Exibição padrão ou personalizada
- Foto personalizada
- Formulário vinculado
- Disponibilidade específica (PRO)

== Formulários ==

Cada formulário pode ter:
- Campos do formulário (FREE: Nome e E-mail / PRO: campos adicionais)
- Modelo de mensagem
- Captura de leads
- Mensagem fora do horário

== Leads ==

Os leads capturados ficam salvos no WordPress.
Recursos:
- Visualização do Lead no admin
- Campos como e-mail e WhatsApp podem aparecer como links clicáveis (mailto / wa.me)
- Exportação CSV (PRO)

== Licença ==

O plugin possui tela de licença para ativação do WhatsChat PRO.
Quando a ativação falhar (chave ou e-mail incorretos), o plugin exibe uma mensagem orientando o usuário a revisar os dados informados.

== External Services ==

Este plugin pode se conectar a serviços externos nos seguintes cenários:

1) Validação de Licença (PRO)
- Quando o usuário ativa/valida/desativa a licença PRO no painel, o plugin faz requisições HTTP para a API do fornecedor.
- Dados enviados podem incluir: chave da licença, e-mail do comprador, domínio do site, URLs do site, versão do plugin, versões do PHP e WordPress e um identificador da instalação.
- Finalidade: ativar e validar o status da licença e liberar recursos PRO.
- Serviço: https://designervip.com.br (API via REST)
- O serviço externo é utilizado somente quando o usuário interage com a tela de licença ou quando a validação automática estiver programada.

2) Biblioteca de ícones (Remix Icon)
- Para exibir ícones, o plugin carrega a folha de estilos do Remix Icon via CDN.
- URL: https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css
- Licença: Apache License 2.0 — https://www.apache.org/licenses/LICENSE-2.0
- Compatível com GPLv2 or later (via GPLv3).

== Frequently Asked Questions ==

= O plugin é gratuito? =
Sim. O WhatsChat possui uma versão FREE completa com os recursos essenciais. Recursos avançados estão disponíveis na versão PRO.

= Preciso de uma conta para usar? =
Não. Para a versão FREE, nenhuma conta é necessária. A versão PRO requer uma licença adquirida em https://designervip.com.br.

= O plugin salva dados dos visitantes? =
Somente se o administrador habilitar a opção "Leads (Envios de formulários)" no formulário. Veja a seção Privacy para mais detalhes.

= O plugin é compatível com WooCommerce? =
Sim. O plugin suporta variáveis dinâmicas de produto WooCommerce no modelo de mensagem.

= Onde configuro o plugin? =
Acesse o menu "WhatsChat" no painel administrativo do WordPress.

= Como funciona a versão PRO? =
Após adquirir a licença em https://designervip.com.br, acesse WhatsChat > Licença no painel e ative com sua chave e e-mail do comprador.

== Privacy ==

O WhatsChat pode coletar e armazenar dados pessoais dependendo da configuração do administrador:

1) Leads (Envios de formulários)
Quando o administrador habilita a opção "Leads (Envios de formulários)" no formulário, o plugin pode armazenar:
- Dados preenchidos pelo usuário no formulário (ex.: nome, e-mail, WhatsApp, mensagem)
- URL e título da página atual
- Endereço IP do visitante
- Data/hora do envio

Esses dados ficam armazenados no banco de dados do próprio WordPress (como posts do tipo "Lead" e/ou em tabela dedicada) e podem ser visualizados no painel administrativo por usuários autorizados.

Esses dados não são enviados a terceiros (exceto quando a mensagem é enviada ao WhatsApp do contato, o que ocorre diretamente pelo dispositivo do visitante via link wa.me).

2) Licença PRO
Quando o usuário ativa/valida a licença PRO, o plugin realiza requisições à API do fornecedor (ver seção "External Services"). Os dados enviados são utilizados exclusivamente para fins de validação de licença.

Recomendação:
Caso você utilize recursos de LGPD/RGPD, publique uma Política de Privacidade no seu site informando o uso do WhatsChat e quais dados são coletados e para qual finalidade.

== Requisitos ==

- WordPress 5.8 ou superior
- PHP 7.4 ou superior

== Instalação ==

1. Envie a pasta do plugin para `/wp-content/plugins/`
2. Ative o plugin no painel do WordPress
3. Acesse o menu "WhatsChat"
4. Crie os contatos
5. Crie os formulários
6. Vincule cada contato ao formulário desejado
7. Configure o botão, a visibilidade e textos
8. (Opcional) Ative o salvamento de leads no formulário
9. Teste no frontend

== Screenshots ==

1. Botão flutuante de WhatsApp no frontend
2. Caixa de chat com lista de contatos
3. Formulário de contato integrado
4. Painel de configurações — Geral
5. Painel de configurações — Botão
6. Painel de configurações — Visibilidade
7. Tela de Leads no painel administrativo
8. Tela de Licença PRO

== Changelog ==

= 2.2.0 =
- Adicionado CPT de Contatos e Formulários
- Adicionada captura de Leads no WordPress
- Adicionado sistema de licença FREE/PRO com validação remota, cache local e período de tolerância
- Melhorias na UI/UX do painel administrativo (padronização visual)
- Melhorias na tela de Leads (ação "Ver" e detalhes aprimorados)
- Adicionada opção (FREE) para ativar/desativar a exibição do botão no site (Configurações > Geral)
- Ajustes de layout e compatibilidade visual no frontend
- Documentação de privacidade e serviços externos para conformidade com WordPress.org

= 1.0.0 =
- Lançamento inicial do plugin

== Upgrade Notice ==

= 2.2.0 =
Esta versão adiciona suporte completo a contatos, formulários por contato, sistema de licença FREE/PRO, melhorias no painel e opção para ativar/desativar a exibição do botão no site.