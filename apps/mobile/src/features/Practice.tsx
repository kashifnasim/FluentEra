import {useEffect,useState} from "react";
import {randomUUID} from "expo-crypto";
import {Page,Body,Button,Field,Card,useAction} from "../components/UI";
import {Playback} from "../components/Playback";
import {Recorder} from "./Recorder";
import {api} from "../lib/api";
import type {Item} from "./Diagnostic";
type Feedback={explanation?:string;strengths:string[];issues:{excerpt:string;correction:string;explanation:string}[];corrected_text?:string;natural_text?:string;articulate_text?:string;retry_prompt:string;transfer_prompt:string;evidence_limitations:string[];transcript?:string;transcript_source?:string};
export type Sample={id:string;state:string;parent_id:string|null;recording_id:string|null;task:string;skill:string;phase:string;response:string|null;feedback:Feedback|null;created_at:string};
export type Task=Omit<Item,"level">&{level:string|null;transfer:string;transfer_item?:Item;caption?:string};
export function Session({task,plan,back}:{task:Task;plan:string;back:()=>void}){
  const [sample,setSample]=useState<Sample|null>(null),[root,setRoot]=useState(""),[phase,setPhase]=useState("initial"),[text,write]=useState(""),[recording,attach]=useState(""),[key,newKey]=useState(randomUUID),[message,setMessage]=useState(""),[caption,showCaption]=useState(false);
  const {run,status,busy}=useAction();
  const pending=sample?.state==="queued"?sample.id:null;
  useEffect(()=>{
    if(!pending)return;let alive=true,delay=750,timer:ReturnType<typeof setTimeout>;
    async function poll(){try{const current=await api<Sample>("/attempts/"+pending);if(!alive)return;setSample(current);setMessage("");if(current.state!=="queued")return}catch{if(!alive)return;setMessage("Waiting for a connection. Checking again…")}delay=Math.min(delay*2,8000);timer=setTimeout(poll,delay)}
    timer=setTimeout(poll,delay);return ()=>{alive=false;clearTimeout(timer)};
  },[pending]);
  const item=phase==="transfer"&&task.transfer_item?task.transfer_item:task;
  async function submit(answer=text){const a=await api<Sample>("/attempts","POST",{task:task.id,plan_id:plan,phase,parent_id:root||null,request_id:key,answer,recording_id:recording||null});setSample(a);if(phase==="initial")setRoot(a.id)}
  function again(p:string){setPhase(p);setSample(null);write("");attach("");newKey(randomUUID());showCaption(false)}
  const f=sample?.feedback;
  if(sample)return <Page title={f?"Your feedback":"Coaching your response"}>{f?<><Card><Body>{f.transcript_source?"Transcript · "+f.transcript_source:"Your response"}</Body><Body>{f.transcript||sample.response||"Recording saved."}</Body>{f.strengths.map(v=><Body key={v}>{v}</Body>)}</Card>
    {f.explanation&&<Body>{f.explanation}</Body>}{f.issues.map(i=><Card key={i.excerpt}><Body>{i.excerpt} → {i.correction}</Body><Body>{i.explanation}</Body></Card>)}{f.corrected_text&&<Body>Correction · {f.corrected_text}</Body>}{f.natural_text&&<Body>Optional natural phrasing · {f.natural_text}</Body>}{f.articulate_text&&<Body>Optional structured phrasing · {f.articulate_text}</Body>}
    {f.evidence_limitations.map(v=><Body key={v}>{v}</Body>)}<Body>{f.retry_prompt}</Body><Button label="Retry this pattern" onPress={()=>again("retry")}/><Body>{f.transfer_prompt}</Body><Button secondary label="Apply it in a new situation" onPress={()=>again("transfer")}/></>:sample.state==="failed"?<><Body>Feedback could not be completed. Check your permissions and try again.</Body><Button label="Retry processing" onPress={()=>run(async()=>setSample(await api<Sample>("/attempts/"+sample.id+"/recover","POST")))}/></>:<Body>{message||"Your response is saved. Waiting for the fixture worker…"}</Body>}{status}<Button secondary label="Return to Today" onPress={back}/></Page>;
  return <Page title={item.skill+" practice"}><Card><Body>{item.descriptor}</Body><Body>{phase==="transfer"?task.transfer:item.prompt}</Body></Card>{item.passage&&<Body>{item.passage}</Body>}{item.audio&&<Playback url={item.audio}/>}
    {task.caption&&phase!=="transfer"&&<><Button secondary label="Practice captions" onPress={()=>showCaption(!caption)}/>{caption&&<Body>{task.caption}</Body>}</>}
    {item.skill==="speaking"&&<>{recording?<Body>Recording ready.</Body>:<Recorder onUploaded={attach}/>}<Field label="Your transcript (optional)" value={text} onChange={write} multiline/></>}
    {item.skill==="writing"&&<Field label="Your response" value={text} onChange={write} multiline/>}
    {status}{item.options?item.options.map(x=><Button key={x} label={x} disabled={busy} onPress={()=>run(()=>submit(x))}/>):<Button label="Get feedback" disabled={busy||(item.skill==="speaking"?!recording:!text.trim())} onPress={()=>run(()=>submit())}/>}
    <Button secondary label="Leave this task" onPress={back}/></Page>
}
