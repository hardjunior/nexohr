import { createClient } from 'https://esm.sh/@supabase/supabase-js@2';

async function verifyStripeSignature(payload: string, sigHeader: string, secret: string): Promise<boolean> {
  const parts = Object.fromEntries(sigHeader.split(',').map((kv) => kv.split('=')));
  const timestamp = parts['t'];
  const v1 = parts['v1'];
  if (!timestamp || !v1) return false;

  const key = await crypto.subtle.importKey(
    'raw',
    new TextEncoder().encode(secret),
    { name: 'HMAC', hash: 'SHA-256' },
    false,
    ['sign']
  );
  const signed = await crypto.subtle.sign('HMAC', key, new TextEncoder().encode(`${timestamp}.${payload}`));
  const expected = Array.from(new Uint8Array(signed), (b) => b.toString(16).padStart(2, '0')).join('');
  return expected === v1;
}

Deno.serve(async (req) => {
  try {
    const webhookSecret = Deno.env.get('STRIPE_WEBHOOK_SECRET') ?? '';
    const supabaseUrl = Deno.env.get('SUPABASE_URL') ?? '';
    const serviceKey = Deno.env.get('SUPABASE_SERVICE_ROLE_KEY') ?? '';

    const rawBody = await req.text();
    const sig = req.headers.get('stripe-signature') ?? '';
    if (!webhookSecret || !(await verifyStripeSignature(rawBody, sig, webhookSecret))) {
      return new Response('Invalid signature', { status: 400 });
    }

    const event = JSON.parse(rawBody);
    const admin = createClient(supabaseUrl, serviceKey);

    if (event.type === 'checkout.session.completed') {
      const session = event.data.object;
      const companyUuid = session.client_reference_id;
      const customerId = session.customer;
      const subscriptionId = session.subscription;

      if (companyUuid) {
        const { data: comp } = await admin.from('companies').select('id').eq('uuid', companyUuid).maybeSingle();
        if (comp) {
          const nextEnd = new Date(Date.now() + 30 * 86400 * 1000).toISOString();
          await admin.from('companies').update({
            subscription_status: 'active',
            payment_method: 'stripe_card',
            stripe_customer_id: customerId,
            stripe_subscription_id: subscriptionId,
            subscription_ends_at: nextEnd,
            next_billing_at: nextEnd,
            suspension_reason: null,
          }).eq('id', comp.id);

          await admin.from('invoices').update({
            status: 'paid',
            paid_at: new Date().toISOString(),
            payment_reference: session.id,
          }).eq('company_id', comp.id).in('status', ['pending', 'overdue']);
        }
      }
    } else if (event.type === 'invoice.payment_succeeded') {
      const inv = event.data.object;
      const customerId = inv.customer;
      const { data: comp } = await admin.from('companies').select('id').eq('stripe_customer_id', customerId).maybeSingle();
      if (comp) {
        const nextEnd = new Date(Date.now() + 30 * 86400 * 1000).toISOString();
        await admin.from('companies').update({
          subscription_status: 'active',
          subscription_ends_at: nextEnd,
          next_billing_at: nextEnd,
          suspension_reason: null,
        }).eq('id', comp.id);
      }
    } else if (event.type === 'invoice.payment_failed' || event.type === 'customer.subscription.deleted') {
      const obj = event.data.object;
      const customerId = obj.customer;
      const { data: comp } = await admin.from('companies').select('id').eq('stripe_customer_id', customerId).maybeSingle();
      if (comp) {
        await admin.from('companies').update({
          subscription_status: 'suspended',
          suspension_reason: 'Acesso suspenso automaticamente por falha ou cancelamento do pagamento mensal.',
        }).eq('id', comp.id);
      }
    }

    return new Response(JSON.stringify({ received: true }), { status: 200 });
  } catch (err) {
    return new Response(JSON.stringify({ error: String(err) }), { status: 500 });
  }
});
