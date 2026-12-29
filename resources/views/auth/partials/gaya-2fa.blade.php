<style>
    * { box-sizing: border-box; }
    body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 16px;
           font-family: system-ui, sans-serif; color: #1f2937; background: linear-gradient(135deg, #1e3a8a, #3b82f6); }
    .kartu { background: #fff; border-radius: 20px; width: 100%; max-width: 420px; padding: 28px; box-shadow: 0 20px 40px rgba(0,0,0,.25); }
    h1 { font-size: 22px; margin: 0 0 8px; } p, li { font-size: 14px; line-height: 1.5; color: #4b5563; }
    input { width: 100%; padding: 13px 14px; border: 1px solid #d1d5db; border-radius: 12px; font-size: 16px; margin: 6px 0; }
    button { width: 100%; padding: 13px; border: 0; border-radius: 12px; background: #2563eb; color: #fff; font-weight: 600; font-size: 15px; cursor: pointer; margin-top: 6px; }
    button.merah { background: #dc2626; } button.abu { background: #6b7280; }
    a { color: #2563eb; font-size: 14px; }
    .ok, .salah { padding: 10px 12px; border-radius: 10px; font-size: 14px; margin: 10px 0; }
    .ok { background: #dcfce7; color: #166534; } .salah { background: #fee2e2; color: #b91c1c; }
    .kunci { font-family: monospace; word-break: break-all; background: #f3f4f6; padding: 10px; border-radius: 10px; font-size: 14px; text-align: center; }
    .cadangan { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; }
    #qr { display: flex; justify-content: center; margin: 12px 0; }
    hr { border: 0; border-top: 1px solid #e5e7eb; margin: 18px 0; }
</style>
