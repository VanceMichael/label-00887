class WebSocketClient {
  constructor() {
    this.ws = null
    this.reconnectTimer = null
    this.heartbeatTimer = null
    this.listeners = new Map()
    this.isConnected = false
  }

  connect(token) {
    if (this.ws?.readyState === WebSocket.OPEN) return

    const protocol = window.location.protocol === 'https:' ? 'wss:' : 'ws:'
    const host = window.location.host
    this.ws = new WebSocket(`${protocol}//${host}/ws`)

    this.ws.onopen = () => {
      console.log('[WS] 连接已打开')
      this.isConnected = true
      this.ws.send(JSON.stringify({ type: 'auth', token }))
      this.startHeartbeat()
    }

    this.ws.onmessage = (event) => {
      console.log('[WS] 收到消息:', event.data)
      try {
        const data = JSON.parse(event.data)
        this.emit(data.type, data)
      } catch (e) {
        console.error('[WS] 解析消息失败:', e)
      }
    }

    this.ws.onclose = (event) => {
      console.log('[WS] 连接关闭:', event.code, event.reason)
      this.isConnected = false
      this.stopHeartbeat()
      this.scheduleReconnect(token)
    }

    this.ws.onerror = (error) => {
      console.error('[WS] 连接错误:', error)
      this.ws?.close()
    }
  }

  disconnect() {
    this.stopHeartbeat()
    clearTimeout(this.reconnectTimer)
    if (this.ws) {
      this.ws.close()
      this.ws = null
    }
    this.isConnected = false
  }

  send(data) {
    if (this.ws?.readyState === WebSocket.OPEN) {
      this.ws.send(JSON.stringify(data))
    }
  }

  sendMessage(conversationId, content) {
    this.send({ type: 'message', conversation_id: conversationId, content })
  }

  on(event, callback) {
    if (!this.listeners.has(event)) {
      this.listeners.set(event, new Set())
    }
    this.listeners.get(event).add(callback)
  }

  off(event, callback) {
    this.listeners.get(event)?.delete(callback)
  }

  emit(event, data) {
    this.listeners.get(event)?.forEach(cb => cb(data))
  }

  startHeartbeat() {
    this.heartbeatTimer = setInterval(() => {
      this.send({ type: 'ping' })
    }, 30000)
  }

  stopHeartbeat() {
    clearInterval(this.heartbeatTimer)
  }

  scheduleReconnect(token) {
    clearTimeout(this.reconnectTimer)
    this.reconnectTimer = setTimeout(() => {
      if (token) this.connect(token)
    }, 3000)
  }
}

export const wsClient = new WebSocketClient()
export default wsClient
