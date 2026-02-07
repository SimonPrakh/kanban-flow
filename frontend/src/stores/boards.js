import { defineStore } from 'pinia'
import { ref } from 'vue'
import { boardsApi } from '@/services/api'

export const useBoardsStore = defineStore('boards', () => {
  const boards = ref([])
  const currentBoard = ref(null)
  const loading = ref(false)
  const error = ref(null)

  async function fetchBoards(params = {}) {
    loading.value = true
    error.value = null
    try {
      const response = await boardsApi.getAll(params)
      boards.value = response.data.data
      return response.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to fetch boards'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function fetchBoard(id) {
    loading.value = true
    error.value = null
    try {
      const response = await boardsApi.get(id)
      currentBoard.value = response.data.data
      return response.data.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to fetch board'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function createBoard(data) {
    loading.value = true
    try {
      const response = await boardsApi.create(data)
      boards.value.push(response.data.data)
      return response.data.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to create board'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function updateBoard(id, data) {
    loading.value = true
    try {
      const response = await boardsApi.update(id, data)
      const index = boards.value.findIndex(b => b.id === id)
      if (index !== -1) boards.value[index] = response.data.data
      if (currentBoard.value?.id === id) currentBoard.value = response.data.data
      return response.data.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to update board'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function deleteBoard(id) {
    loading.value = true
    try {
      await boardsApi.delete(id)
      boards.value = boards.value.filter(b => b.id !== id)
      if (currentBoard.value?.id === id) currentBoard.value = null
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to delete board'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function addMember(boardId, data) {
    try {
      await boardsApi.addMember(boardId, data)
      await fetchBoard(boardId)
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to add member'
      throw err
    }
  }

  async function removeMember(boardId, userId) {
    try {
      await boardsApi.removeMember(boardId, userId)
      await fetchBoard(boardId)
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to remove member'
      throw err
    }
  }

  return {
    boards,
    currentBoard,
    loading,
    error,
    fetchBoards,
    fetchBoard,
    createBoard,
    updateBoard,
    deleteBoard,
    addMember,
    removeMember,
  }
})
