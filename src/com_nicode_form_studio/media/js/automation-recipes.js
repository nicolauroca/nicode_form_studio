export function emailRecipe(kind, {recipient, emailField, subject, reply, start = 0, uuid = () => crypto.randomUUID()}) {
  if (!['notify', 'reply', 'both'].includes(kind)) throw new TypeError('Unknown recipe');
  if (kind !== 'reply' && (!recipient || /[\r\n]/.test(recipient))) throw new TypeError('Missing recipient');
  if (kind !== 'notify' && !emailField) throw new TypeError('Missing email field');
  const actions = [];
  const add = (type, config) => actions.push({uuid:uuid(), type, enabled:true, order:start + actions.length, failure_policy:'non_blocking', config});
  if (kind !== 'reply') add('email_notification', {to:[recipient], subject, email_format:'text', body_text:'{{response.summary}}', ...(emailField ? {reply_to_field:emailField} : {})});
  if (kind !== 'notify') add('email_autoresponse', {email_field:emailField, subject, email_format:'text', body_text:reply});
  return actions;
}
