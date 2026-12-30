import QRCode from 'qrcode';
const base=document.getElementById('qr-base');
base.value=new URL('index.php',window.location.href).href;
document.getElementById('make-qr').addEventListener('click',async()=>{
 const msg=document.getElementById('qr-message');
 const link=document.getElementById('qr-link');
 const download=document.getElementById('qr-download');
 link.hidden=download.hidden=true;
 try{
  const url=new URL(base.value);
  if(!['http:','https:'].includes(url.protocol)||url.username||url.password)throw new Error('Nhập địa chỉ HTTP/HTTPS hợp lệ, không chứa mật khẩu.');
  const service=document.getElementById('qr-service').value;
  if(!service)throw new Error('Chưa có dịch vụ đang hoạt động.');
  url.search='';url.hash='';url.searchParams.set('page','survey');url.searchParams.set('service',service);
  const canvas=document.getElementById('qr-canvas');
  await QRCode.toCanvas(canvas,url.href,{width:320,margin:4,errorCorrectionLevel:'M'});
  link.href=url.href;link.textContent=url.href;download.href=canvas.toDataURL('image/png');
  link.hidden=download.hidden=false;msg.textContent='Mã QR đã tạo. Hãy quét thử trước khi in.';
 }catch(e){msg.textContent=e.message;}
});
