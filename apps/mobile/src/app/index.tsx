import {useEffect,useState} from "react";
import * as SecureStore from "expo-secure-store";
import {api,sessionKey,type Profile} from "../lib/api";
import {SignIn,Preferences} from "../features/Account";
import {Page,Body,Button,useAction} from "../components/UI";
import {Diagnostic,type Run} from "../features/Diagnostic";
import {Session,type Task} from "../features/Practice";
export default function Home(){
  const [task,setTask]=useState<Task|null>(null);
  const [diagnostic,setDiagnostic]=useState<Run|null>(null);
  const [p,setProfile]=useState<Profile|null>(null),[editing,setEditing]=useState(false),[loading,setLoading]=useState(true),[loadError,setLoadError]=useState("");
  const {run,status}=useAction();
  const [reload,requestReload]=useState(0);
  useEffect(()=>{
    let active=true;
    async function load(){return await SecureStore.getItemAsync(sessionKey)?api<Profile>("/me/profile"):null}
    load().then(value=>{if(active){setProfile(value);setLoadError("")}}).catch(e=>{if(active)setLoadError(e.message)}).finally(()=>{if(active)setLoading(false)});
    return ()=>{active=false};
  },[reload]);
  if(loading||loadError)return <Page title="Opening your workspace"><Body>{loadError||"Loading your preferences…"}</Body>{loadError&&<><Button label="Try again" onPress={()=>{setLoading(true);requestReload(reload+1)}}/><Button secondary label="Sign in again" onPress={()=>run(async()=>{await SecureStore.deleteItemAsync(sessionKey);setLoadError("");setProfile(null)})}/>{status}</>}</Page>;
  if(!p)return <SignIn onLogin={setProfile}/>;
  if(editing||!p.consent_version)return <Preferences initial={p} onSave={v=>{setProfile(v);setEditing(false)}}/>;
  if(task)return <Session task={task} back={()=>setTask(null)}/>;
  if(diagnostic)return <Diagnostic initial={diagnostic} back={()=>setDiagnostic(null)}/>;
  return <Page title="Today"><Button label="Speaking practice" onPress={()=>setTask({id:"duration-speaking",skill:"speaking",level:null,descriptor:"Explain a duration",prompt:"Tell a neighbour how long you have lived somewhere.",transfer:"Tell a new colleague how long you have studied a subject."})}/><Button label="Open skill diagnostic" onPress={()=>run(async()=>setDiagnostic(await api<Run>("/assessments","POST")))}/><Body>{p.goal}</Body><Body>{p.minutes} minutes · Target {p.target}</Body><Button secondary label="Learning preferences" onPress={()=>setEditing(true)}/>{status}<Button secondary label="Sign out" onPress={()=>run(async()=>{await api("/logout","POST");await SecureStore.deleteItemAsync(sessionKey);setProfile(null)})}/></Page>
}
