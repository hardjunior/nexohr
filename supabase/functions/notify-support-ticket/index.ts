import { createClient } from 'https://esm.sh/@supabase/supabase-js@2';

const corsHeaders = {
  'Access-Control-Allow-Origin': '*',
  'Access-Control-Allow-Headers': 'authorization, x-client-info, apikey, content-type',
};

function escapeHtml(value: unknown): string {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

Deno.serve(async (req) => {
  if (req.method === 'OPTIONS') {
    return new Response('ok', { headers: corsHeaders });
  }

  try {
    const supabaseUrl = Deno.env.get('SUPABASE_URL') ?? '';
    const anonKey = Deno.env.get('SUPABASE_ANON_KEY') ?? '';
    const serviceKey = Deno.env.get('SUPABASE_SERVICE_ROLE_KEY') ?? '';
    const resendKey = Deno.env.get('RESEND_API_KEY') ?? '';
    const mailFrom = Deno.env.get('SUPPORT_FROM_EMAIL') ?? 'NexoHR <onboarding@resend.dev>';

    const body = await req.json();
    const admin = createClient(supabaseUrl, serviceKey);
    const { data: cfg } = await admin
      .from('platform_settings')
      .select('support_notification_email, support_webhook_url')
      .eq('id', 1)
      .maybeSingle();

    const adminEmail = cfg?.support_notification_email ?? '';

    // 1. Mensagem pública enviada via /contacto/ (sem expor email do administrador no site)
    if (body?.contact_inquiry_id) {
      const { data: inq } = await admin
        .from('contact_inquiries')
        .select('*')
        .eq('id', Number(body.contact_inquiry_id))
        .maybeSingle();

      if (!inq) {
        return new Response(JSON.stringify({ error: 'Inquiry not found' }), { status: 404, headers: corsHeaders });
      }

      const inboxUrl = 'https://nexohr.pt/app/#/vendor/support';
      if (resendKey && adminEmail) {
        await fetch('https://api.resend.com/emails', {
          method: 'POST',
          headers: {
            Authorization: `Bearer ${resendKey}`,
            'Content-Type': 'application/json',
          },
          body: JSON.stringify({
            from: mailFrom,
            to: [adminEmail],
            reply_to: inq.email,
            subject: `[NexoHR Contacto] ${inq.subject} — ${inq.name}`,
            html: `
              <h2>Novo Pedido de Contacto via nexohr.pt</h2>
              <p><strong>Nome:</strong> ${escapeHtml(inq.name)}</p>
              <p><strong>Email:</strong> ${escapeHtml(inq.email)}</p>
              <p><strong>Empresa:</strong> ${escapeHtml(inq.company_name || '-')}</p>
              <p><strong>Assunto:</strong> ${escapeHtml(inq.subject)}</p>
              <blockquote style="background:#f5f8f9;padding:12px 16px;border-left:3px solid #00abc1;">${escapeHtml(inq.message).replace(/\n/g, '<br>')}</blockquote>
              <p><a href="${inboxUrl}" style="display:inline-block;padding:10px 18px;background:#00abc1;color:#fff;text-decoration:none;border-radius:6px;">Ver no Painel Admin</a></p>
            `,
          }),
        });
      }

      if (cfg?.support_webhook_url) {
        await fetch(cfg.support_webhook_url, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            event: 'public_contact',
            name: inq.name,
            email: inq.email,
            company: inq.company_name,
            subject: inq.subject,
            message: inq.message,
            inbox_url: inboxUrl,
          }),
        });
      }

      return new Response(JSON.stringify({ ok: true }), { status: 200, headers: { ...corsHeaders, 'Content-Type': 'application/json' } });
    }

    // 2. Ticket ou resposta autenticada por empresa
    const authHeader = req.headers.get('Authorization') ?? '';
    const userClient = createClient(supabaseUrl, anonKey, {
      global: { headers: { Authorization: authHeader } },
    });
    const { data: authData, error: authErr } = await userClient.auth.getUser();
    if (authErr || !authData.user) {
      return new Response(JSON.stringify({ error: 'Unauthorized' }), { status: 401, headers: corsHeaders });
    }

    const { ticket_id, message_id, event } = body;
    const [{ data: appUser }, { data: ticket }, { data: msg }] = await Promise.all([
      admin.from('users').select('id, company_id, role').eq('auth_user_id', authData.user.id).maybeSingle(),
      admin.from('support_tickets').select('*, companies(name, billing_email)').eq('id', Number(ticket_id)).maybeSingle(),
      admin.from('support_messages').select('*').eq('id', Number(message_id)).maybeSingle(),
    ]);

    if (!appUser || !ticket || !msg) {
      return new Response(JSON.stringify({ error: 'Not found' }), { status: 404, headers: corsHeaders });
    }
    if (appUser.role !== 'platform_owner' && appUser.company_id !== ticket.company_id) {
      return new Response(JSON.stringify({ error: 'Forbidden' }), { status: 403, headers: corsHeaders });
    }

    const companyName = ticket.companies?.name ?? `Empresa #${ticket.company_id}`;
    const chatUrl = `https://nexohr.pt/app/#/vendor/support/${ticket.id}`;

    if (resendKey && adminEmail) {
      const subjectPrefix = event === 'ticket_created' ? 'Novo Ticket' : 'Nova Mensagem';
      await fetch('https://api.resend.com/emails', {
        method: 'POST',
        headers: {
          Authorization: `Bearer ${resendKey}`,
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          from: mailFrom,
          to: [adminEmail],
          reply_to: ticket.companies?.billing_email || undefined,
          subject: `[NexoHR Suporte] ${subjectPrefix} ${ticket.ticket_code} — ${companyName}`,
          html: `
            <h2>${subjectPrefix} de Suporte (${escapeHtml(ticket.ticket_code)})</h2>
            <p><strong>Empresa:</strong> ${escapeHtml(companyName)}</p>
            <p><strong>Assunto:</strong> ${escapeHtml(ticket.subject)}</p>
            <p><strong>Categoria / Prioridade:</strong> ${escapeHtml(ticket.category)} / ${escapeHtml(ticket.priority)}</p>
            <p><strong>Enviado por:</strong> ${escapeHtml(msg.sender_name)}</p>
            <blockquote style="background:#f5f8f9;padding:12px 16px;border-left:3px solid #00abc1;">${escapeHtml(msg.message).replace(/\n/g, '<br>')}</blockquote>
            <p><a href="${chatUrl}" style="display:inline-block;padding:10px 18px;background:#00abc1;color:#fff;text-decoration:none;border-radius:6px;">Responder no Chat da Empresa</a></p>
          `,
        }),
      });
    }

    if (cfg?.support_webhook_url) {
      await fetch(cfg.support_webhook_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          event,
          ticket_code: ticket.ticket_code,
          company: companyName,
          subject: ticket.subject,
          priority: ticket.priority,
          sender: msg.sender_name,
          message: msg.message,
          chat_url: chatUrl,
        }),
      });
    }

    return new Response(JSON.stringify({ ok: true }), { status: 200, headers: { ...corsHeaders, 'Content-Type': 'application/json' } });
  } catch (err) {
    return new Response(JSON.stringify({ error: String(err) }), { status: 500, headers: corsHeaders });
  }
});
