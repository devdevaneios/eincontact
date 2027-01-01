# EinContact

**A contact form for XOOPS 2.7. Members write, you receive an e-mail.**

[Português](#português) · [Form fields](#form-fields) · [Known limits](#known-limits)

![The contact form](docs/screenshot.png)

## What it does

- Sends each message to one e-mail address, with the sender in Reply-To
- You choose the fields, in plain text, in the module preferences
- File attachments, limited by extension and to 1 MB
- Spam protection: image code or reCAPTCHA v2
- Protected against forged submissions (CSRF) with the XOOPS token
- English and Portuguese

## Requirements

| | Minimum | Tested |
|---|---|---|
| XOOPS | 2.7.0 | 2.7.7 |
| PHP | 8.2, with GD for the image code | 8.4 |

Messages are sent with the e-mail settings of your XOOPS site: PHP `mail()`, sendmail or SMTP. The sender is your site, and replies go to the visitor.

## Install

1. Download this repository and rename the folder to `eincontact`.
2. Copy it to the `modules/` folder of your site.
3. In the administration, open **Modules** and install **Contact**.
4. Open the module **Preferences**, set your e-mail address and turn on the image verification or reCAPTCHA. Spam protection is off after the installation.

**Coming from `contato`?** The module has a new name, so XOOPS sees a new module. Copy your preferences, uninstall the old one and install this one.

## Form fields

One field per line in the **Form fields** preference. Options are separated by `|`:

```
type=text|class=fmtext|label=Name|fieldname=fm_name|max=100|req=true
type=text|class=fmtext|label=Email|fieldname=fm_email|max=100|req=true|ver=email
type=textarea|class=fmtextarea|label=Message|fieldname=fm_message|max=1000|rows=6|req=true
type=select|class=fmselect|label=Subject|fieldname=fm_subject|req=true|data=Choose one,Sales,Support
type=file|class=fmfile|label=File|fieldname=fm_file|req=false|allowed=pdf,txt
type=verify|class=fmverify|label=Verification
```

Keep `fm_name` and `fm_email`: they identify the sender.

| Type | Use | Own options |
|---|---|---|
| `text` | one line | `max`, `ver=email` or `ver=url`, `default` |
| `textarea`, `widetextarea` | long text | `max`, `rows`, `default` |
| `password` | hidden text | `max`, `confirm=true` |
| `checkbox` | check boxes | `data=field,text,CHECKED,REQUIRED,...` |
| `radio` | one choice | `data=text,text,text`, `default` |
| `select` | list | `data=hint,text,text`, `multi=true` |
| `selrecip` | list of departments | `data=hint,name,e-mail,name,e-mail` |
| `file` | attachment | `allowed=pdf,txt` |
| `verify` | image code | |
| `openfieldset`, `closefieldset` | group of fields | `legend` |
| `fullblock`, `halfblock` | free text | `text` |

### Lists

In a `select`, **the first option is only a hint**, such as "Choose one". A required list refuses it, so never start the list with a real option.

- `multi=true` lets people pick several options. This list has no hint: every option counts.
- Start an option with `#` to make it a group title: `data=Choose one,#Europe,Lisbon,Madrid`
- An option cannot contain a comma.

### Departments

With `selrecip`, people choose a department and the message goes only to its e-mail address:

```
type=selrecip|class=fmselect|label=Department|data=Choose one,Sales,sales@example.com,Support,support@example.com
```

- After the hint, write each name followed by its e-mail. The addresses never appear on the page.
- The choice is always required. Use only one `selrecip` per form.
- No e-mail for a department? Leave its place empty: `Sales,,Support,support@example.com`.
- If a department has no valid e-mail, the message goes to the general address. Keep a real address in the **E-mail address that receives the messages** preference, even if it used to be `selrecip`.

## Known limits

- Only logged-in users can open the form.
- Each message includes the sender's IP address and host name.
- The first labels and the success message are in Portuguese. Change them in the preferences.

Found something else? [Open an issue](https://github.com/devdevaneios/eincontact/issues).

---

## Português

**Um formulário de contato para o XOOPS 2.7. O usuário escreve, você recebe por e-mail.**

### Instalação

1. Baixe este repositório e renomeie a pasta para `eincontact`.
2. Copie a pasta para `modules/` no seu site.
3. No painel, abra **Módulos** e instale o **Contato**.
4. Nas **Preferências** do módulo, informe seu e-mail e ligue a verificação por imagem ou o reCAPTCHA. A proteção contra spam vem desligada.

Requer XOOPS 2.7.0 e PHP 8.2 ou maiores. O envio usa a configuração de e-mail do seu XOOPS: `mail()` do PHP, sendmail ou SMTP. O remetente é o seu site, e a resposta vai ao visitante.

**Usava o `contato`?** O nome mudou, e o XOOPS vê um módulo novo. Copie suas preferências, desinstale o antigo e instale este.

### Campos do formulário

Um campo por linha na preferência **Campos do formulário**, com as opções separadas por `|`. O exemplo e a tabela de tipos estão em [Form fields](#form-fields). Mantenha `fm_name` e `fm_email`: eles identificam quem enviou.

#### Listas

```
type=select|class=fmselect|label=Assunto|fieldname=fm_assunto|req=true|data=Escolha,Vendas,Suporte
```

No `select`, **a primeira opção é só um aviso**, como "Escolha". A lista obrigatória a recusa, então nunca comece a lista por uma opção de verdade.

- `multi=true` permite marcar várias opções. Essa lista não tem aviso: todas as opções valem.
- Comece com `#` para criar um título de grupo: `data=Escolha,#Europa,Lisboa,Madri`
- Uma opção não pode conter vírgula.

#### Setores

No `selrecip`, a pessoa escolhe um setor e a mensagem vai só para o e-mail dele:

```
type=selrecip|class=fmselect|label=Setor|data=Escolha,Vendas,vendas@example.com,Suporte,suporte@example.com
```

- Depois do aviso, escreva cada nome seguido do e-mail. Os endereços nunca aparecem na página.
- A escolha é sempre obrigatória. Use só um `selrecip` por formulário.
- Setor sem e-mail? Deixe o lugar vazio: `Vendas,,Suporte,suporte@example.com`.
- Setor sem e-mail válido: a mensagem vai para o e-mail geral. Mantenha um endereço de verdade na preferência **E-mail para enviar as mensagens**, mesmo que antes ela fosse `selrecip`.

### Limites conhecidos

- Só usuários logados abrem o formulário.
- Cada mensagem leva o endereço IP e o nome da máquina de quem enviou.

---

## Credits and license

Made by [Einsoft](https://github.com/devdevaneios), based on the [Secure PHP Form Mailer](https://web.archive.org/web/20210507030941/http://www.dagondesign.com/articles/secure-php-form-mailer-script/) by Dagon Design (archived page).

[GNU GPL 2.0](docs/licence.txt)
