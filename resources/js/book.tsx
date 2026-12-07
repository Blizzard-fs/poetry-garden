import React, { Component, useEffect, useRef } from 'react'
import { createRoot } from 'react-dom/client'
import { Canvas, useThree } from '@react-three/fiber'
import { BoxGeometry, CanvasTexture, Color, Group, MeshStandardMaterial, SRGBColorSpace, TextureLoader } from 'three'

class PosterFallback extends Component<{children:React.ReactNode}, {failed:boolean}> {
	state = {failed:false}
	static getDerivedStateFromError() { return {failed:true} }
	render() { return this.state.failed ? null : this.props.children }
}

function Book({host, source}:{host:HTMLElement,source:string}) {
	const {gl,invalidate,viewport} = useThree()
	const group = useRef<Group>(null)
	useEffect(() => {
		const stage = host.parentElement!
		const book = group.current!
		const reduced = matchMedia('(prefers-reduced-motion: reduce)')
		let active = true
		let visible = true
		let frame = 0
		let ready = false
		let targetX = -.14, targetY = -.28
		const renderMovement = () => {
			frame = 0
			if (!active || !visible || document.hidden || reduced.matches) return
			book.rotation.x += (targetX-book.rotation.x)*.13
			book.rotation.y += (targetY-book.rotation.y)*.13
			invalidate()
			if (Math.abs(targetX-book.rotation.x)+Math.abs(targetY-book.rotation.y)>.002) frame = requestAnimationFrame(renderMovement)
		}
		const start = () => { if (!frame) frame = requestAnimationFrame(renderMovement) }
		const aim = (event:PointerEvent) => {
			if (event.pointerType !== 'mouse') return
			const rect = stage.getBoundingClientRect()
			targetY = -.28+(event.clientX-rect.left-rect.width/2)/rect.width*.20
			targetX = -.14+(event.clientY-rect.top-rect.height/2)/rect.height*.13
			start()
		}
		const reset = () => {targetX=-.14; targetY=-.28; start()}
		const sync = () => {
			cancelAnimationFrame(frame); frame=0
			stage.classList.toggle('enhanced',ready && !reduced.matches && visible && !document.hidden)
			if (visible && !document.hidden && !reduced.matches) invalidate()
		}
		const stop = () => { active=false; cancelAnimationFrame(frame); stage.classList.remove('enhanced') }
		const observer = new IntersectionObserver(entries => {visible=entries[0].isIntersecting;sync()})
		observer.observe(stage)
		stage.addEventListener('pointermove',aim)
		stage.addEventListener('pointerleave',reset)
		reduced.addEventListener('change',sync)
		document.addEventListener('visibilitychange',sync)
		const lost = () => {ready=false;sync()}
		gl.domElement.addEventListener('webglcontextlost',lost)
		window.addEventListener('pagehide',stop)
		const texture = new TextureLoader().load(source, () => {
			if (!active) return
			texture.colorSpace=SRGBColorSpace
			const layer = book.children.find(child => child.name==='jacket') as import('three').Mesh<BoxGeometry,MeshStandardMaterial[]>
			layer.material[4].map = texture
			layer.material[4].color = new Color('white')
			layer.material[4].needsUpdate = true
			ready=true
			sync()
		})
		return () => {stop();texture.dispose();observer.disconnect();stage.removeEventListener('pointermove',aim);stage.removeEventListener('pointerleave',reset);reduced.removeEventListener('change',sync);document.removeEventListener('visibilitychange',sync);gl.domElement.removeEventListener('webglcontextlost',lost);window.removeEventListener('pagehide',stop)}
	},[gl,host,invalidate,source])
	const scale=viewport.height*.755/2.8
	const board = '#B19AC7'
	const shadow = React.useMemo(()=>{
		const canvas=document.createElement('canvas')
		canvas.width=canvas.height=128
		const context=canvas.getContext('2d')!
		const gradient=context.createRadialGradient(64,64,18,64,64,64)
		gradient.addColorStop(0,'rgba(55,43,66,.45)');gradient.addColorStop(.65,'rgba(55,43,66,.25)');gradient.addColorStop(1,'rgba(55,43,66,0)')
		context.fillStyle=gradient;context.fillRect(0,0,128,128)
		return new CanvasTexture(canvas)
	},[])
	useEffect(()=>()=>shadow.dispose(),[shadow])
	return <group scale={scale}><mesh position={[.17,-.16,-.22]} rotation={[0,0,.18]}><planeGeometry args={[3.25,3.86]}/><meshBasicMaterial map={shadow} transparent depthWrite={false}/></mesh><group ref={group} rotation={[-.14,-.28,.18]}>
		<mesh position={[0,0,-.13]}><boxGeometry args={[2.07,2.81,.035]}/><meshStandardMaterial color={board}/></mesh>
		<mesh position={[-.007,0,0]}><boxGeometry args={[2.025,2.745,.22]}/><meshStandardMaterial color="#F2EDF5"/></mesh>
		<mesh position={[-1.022,0,0]}><boxGeometry args={[.048,2.8,.27]}/><meshStandardMaterial color={board}/></mesh>
		<mesh name="jacket" position={[0,0,.13]}><boxGeometry args={[2.07,2.81,.04]}/>{[0,1,2,3,4,5].map(i=><meshStandardMaterial key={i} attach={'material-'+i} color={board} roughness={.95}/>)}</mesh>
	</group></group>
}
export function mountBook(host:HTMLElement) {
	if (matchMedia('(prefers-reduced-motion: reduce)').matches) return
	const root = createRoot(host)
	root.render(<PosterFallback><Canvas frameloop="demand" dpr={[1,1.4]} camera={{position:[0,0,6],fov:37}} gl={{alpha:true,antialias:true,powerPreference:'low-power'}} onCreated={({gl})=>{gl.setClearColor(0,0)}} fallback={null}><ambientLight intensity={2}/><directionalLight intensity={1.9} position={[-2,5,6]}/><Book host={host} source={host.dataset.cover!}/></Canvas></PosterFallback>)
}
