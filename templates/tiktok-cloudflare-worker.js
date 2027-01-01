// Mayabon TikTok Events API worker (free Cloudflare) - mirrors Meta final system
// Secrets: TIKTOK_ACCESS_TOKEN, WEBHOOK_SECRET. Vars: TIKTOK_PIXEL_ID, optional TEST_EVENT_CODE
const ALLOWED_ORIGIN = "https://mayabon.com";
async function sha256(s){const b=await crypto.subtle.digest("SHA-256",new TextEncoder().encode(s));return [...new Uint8Array(b)].map(x=>x.toString(16).padStart(2,"0")).join("");}
function normPhone(p){let d=String(p||"").replace(/\D/g,"");if(d.startsWith("01"))d="88"+d;return /^8801[3-9]\d{8}$/.test(d)?("+"+d):"";}
export default{async fetch(req,env){
 const cors={"Access-Control-Allow-Origin":ALLOWED_ORIGIN,"Access-Control-Allow-Methods":"POST,OPTIONS","Access-Control-Allow-Headers":"Content-Type,X-Mayabon-Secret"};
 if(req.method==="OPTIONS")return new Response(null,{headers:cors});
 if(req.method!=="POST")return new Response("ok",{headers:cors});
 const url=new URL(req.url);let body;try{body=await req.json();}catch(e){return Response.json({error:"bad json"},{status:400,headers:cors});}
 let eventName=body.event_name;
 if(url.pathname==="/order-completed"){
   if(!env.WEBHOOK_SECRET||req.headers.get("X-Mayabon-Secret")!==env.WEBHOOK_SECRET)return Response.json({error:"unauthorized"},{status:401,headers:cors});
   eventName="Purchase";
 }
 const ud=body.user_data||{};const user={};
 if(ud.em)user.email=await sha256(String(ud.em).trim().toLowerCase());
 const ph=normPhone(ud.ph);if(ph)user.phone=await sha256(ph);
 if(ud.external_id)user.external_id=await sha256(String(ud.external_id));
 const fn=ud.fn||ud.first_name,ln=ud.ln||ud.last_name,ct=ud.ct||ud.city,st=ud.st||ud.state,zp=ud.zp||ud.zip_code;
 if(fn)user.first_name=await sha256(String(fn).trim().toLowerCase().replace(/[^\p{L}\p{N} ]/gu,""));
 if(ln)user.last_name=await sha256(String(ln).trim().toLowerCase().replace(/[^\p{L}\p{N} ]/gu,""));
 if(ct)user.city=String(ct).toLowerCase().replace(/[^a-z0-9]/g,"");
 if(st)user.state=String(st).toLowerCase().replace(/[^a-z0-9]/g,"");
 if(ud.country)user.country=String(ud.country).toLowerCase().replace(/[^a-z]/g,"").slice(0,2);
 if(zp)user.zip_code=await sha256(String(zp).toLowerCase().replace(/[^a-z0-9]/g,""));
 if(ud.ttclid)user.ttclid=ud.ttclid;
 if(ud.ttp)user.ttp=ud.ttp;
 user.ip=ud.ip||req.headers.get("CF-Connecting-IP")||"";
 user.user_agent=ud.ua||req.headers.get("User-Agent")||"";
 const cd=body.custom_data||{};
 const contents=(Array.isArray(cd.contents)?cd.contents:[]).filter(c=>c&&(c.content_id||c.id)).map(c=>({content_id:String(c.content_id||c.id),content_type:"product",price:Number(c.price??c.item_price??0),quantity:Number(c.quantity||1)}));
 const properties={};
 if(contents.length){properties.contents=contents;properties.content_type="product";}
 const val=Number(cd.value);
 if(Number.isFinite(val)&&val>0){properties.value=val;properties.currency=cd.currency||"BDT";}
 if(cd.order_id&&cd.order_id!=="undefined")properties.order_id=String(cd.order_id);
 const payload={event_source:"web",event_source_id:env.TIKTOK_PIXEL_ID,data:[{event:eventName,event_time:Math.floor(Date.now()/1000),event_id:body.event_id,event_source_url:body.event_source_url||"https://mayabon.com/",user,properties}]};
 if(env.TEST_EVENT_CODE)payload.test_event_code=env.TEST_EVENT_CODE;
 const r=await fetch("https://business-api.tiktok.com/open_api/v1.3/event/track/",{method:"POST",headers:{"Content-Type":"application/json","Access-Token":env.TIKTOK_ACCESS_TOKEN},body:JSON.stringify(payload)});
 const txt=await r.text();
 return new Response(txt,{status:r.status,headers:{...cors,"Content-Type":"application/json"}});
}};
