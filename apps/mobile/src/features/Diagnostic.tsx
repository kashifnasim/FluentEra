import { useState } from "react";
import { useAudioPlayer } from "expo-audio";
import { Alert } from "react-native";
import {Page,Card,Body,Field,Button,useAction} from "../components/UI";
import {api,base} from "../lib/api";
export type Skill="speaking"|"writing"|"reading"|"listening";
export type Item={id:string;skill:Skill;level:string;prompt:string;descriptor:string;options?:string[];passage?:string;audio?:string};
type Result={range:string[]|null;reason:string;next:string;observations:{task:string;observed:string;excerpt:string}[];limitations:string[]};
export type Run={id:string;pool:string;finished_at:string|null;next:Record<Skill,Item|null>;results:Record<Skill,Result>|null};
export const skills:Skill[]=["speaking","writing","listening","reading"];
export function Playback({url,label="Play passage"}:{url:string;label?:string}) {
  const player=useAudioPlayer(url.startsWith("/")?base.replace(/\/api\/v1\/?$/,"")+url:url);
  const {run,status}=useAction();
  return <>{status}<Button secondary label={label} onPress={()=>run(async()=>{await player.seekTo(0);player.play()})}/></>
}
export function Diagnostic({initial,back}:{initial:Run;back:()=>void}){
  const [r,set]=useState(initial),[chosen,choose]=useState<Skill|null>(null),[answer,write]=useState("");
  const {run,status,busy}=useAction();const item=chosen?r.next[chosen]:null;
  async function submit(skip=false,value=answer){if(!item)return;set(await api<Run>("/assessments/"+r.id+"/attempts","POST",{skill:chosen,item:item.id,answer:value,skip}));write("");choose(null)}
  if(item)return <Page title={item.skill+" assessment"}><Body>{item.prompt}</Body>{item.passage&&<Card><Body>{item.passage}</Body></Card>}{item.audio&&<Playback url={item.audio}/>}
    {item.options?.map(x=><Button key={x} disabled={busy} label={x} onPress={()=>run(()=>submit(false,x))}/>)}
    {item.skill==="writing"&&<><Field label="Your independent response" value={answer} onChange={write} multiline/><Button label="Submit response" onPress={()=>run(()=>submit())} disabled={busy}/></>}
    {item.skill==="speaking"&&<Body>A recording is needed to assess spoken language. Skipping leaves it unassessed.</Body>}
    {status}<Button secondary label="Skip this skill" onPress={()=>run(()=>submit(true))}/><Button secondary label="Save and leave" onPress={back}/></Page>;
  if(r.results)return <Page title="Your skill profile"><Body>Estimated CEFR ranges for learning. This fixture assessment has limited evidence and has not been calibrated.</Body>{skills.map(s=>{const v=r.results![s];return <Card key={s}><Body>{s} · {v.range?.join("–")??"Unassessed"}</Body><Body>{v.reason}</Body>{v.observations.map(o=><Body key={o.task}>{o.observed} {o.excerpt}</Body>)}<Body>Next ability · {v.next}</Body>{v.limitations.map(l=><Body key={l}>{l}</Body>)}</Card>})}{status}<Button label="Return to Today" onPress={back}/>{r.pool==="diagnostic"&&<Button secondary label="Begin fresh reassessment" onPress={()=>run(async()=>set(await api<Run>("/assessments","POST",{followup:true})))}/>}</Page>;
  return <Page title="Your diagnostic"><Body>Work independently. Your place is saved after each response. You can practice with any skill left unassessed.</Body>{skills.map(s=><Button key={s} secondary disabled={!r.next[s]||busy} label={s+(r.next[s]?"":" · finished")} onPress={()=>choose(s)}/>)}{status}<Button label="Finish and view evidence" onPress={()=>Alert.alert("Finish this assessment?","Unfinished skills may remain unassessed.",[{text:"Continue later",style:"cancel"},{text:"Finish",onPress:()=>run(async()=>set(await api<Run>("/assessments/"+r.id+"/finish","POST")))}])}/><Button secondary label="Return to Today" onPress={back}/></Page>
}
