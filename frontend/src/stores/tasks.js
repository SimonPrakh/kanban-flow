import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { tasksApi, subtasksApi } from '@/services/api'

export const useTasksStore = defineStore('tasks', () => {
  const tasks = ref([])
  const currentTask = ref(null)
  const loading = ref(false)
  const error = ref(null)

  const tasksByStatus = computed(() => ({
    todo: tasks.value.filter(t => t.status === 'todo'),
    in_progress: tasks.value.filter(t => t.status === 'in_progress'),
    review: tasks.value.filter(t => t.status === 'review'),
    done: tasks.value.filter(t => t.status === 'done'),
  }))

  async function fetchTasks(params = {}) {
    loading.value = true
    error.value = null
    try {
      const response = await tasksApi.getAll(params)
      tasks.value = response.data.data
      return response.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to fetch tasks'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function fetchTask(id) {
    loading.value = true
    try {
      const response = await tasksApi.get(id)
      currentTask.value = response.data.data
      return response.data.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to fetch task'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function createTask(data) {
    loading.value = true
    try {
      const response = await tasksApi.create(data)
      tasks.value.push(response.data.data)
      return response.data.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to create task'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function updateTask(id, data) {
    loading.value = true
    try {
      const response = await tasksApi.update(id, data)
      const index = tasks.value.findIndex(t => t.id === id)
      if (index !== -1) tasks.value[index] = response.data.data
      if (currentTask.value?.id === id) currentTask.value = response.data.data
      return response.data.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to update task'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function updateTaskStatus(id, status) {
    const task = tasks.value.find(t => t.id === id)
    if (task) {
      const oldStatus = task.status
      task.status = status
      try {
        await updateTask(id, { ...task, status })
      } catch {
        task.status = oldStatus
      }
    }
  }

  async function deleteTask(id) {
    loading.value = true
    try {
      await tasksApi.delete(id)
      tasks.value = tasks.value.filter(t => t.id !== id)
      if (currentTask.value?.id === id) currentTask.value = null
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to delete task'
      throw err
    } finally {
      loading.value = false
    }
  }

  async function completeTask(id) {
    try {
      const response = await tasksApi.complete(id)
      const index = tasks.value.findIndex(t => t.id === id)
      if (index !== -1) tasks.value[index] = response.data.data
      return response.data.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to complete task'
      throw err
    }
  }

  async function reopenTask(id) {
    try {
      const response = await tasksApi.reopen(id)
      const index = tasks.value.findIndex(t => t.id === id)
      if (index !== -1) tasks.value[index] = response.data.data
      return response.data.data
    } catch (err) {
      error.value = err.response?.data?.message || 'Failed to reopen task'
      throw err
    }
  }

  // Subtasks
  async function toggleSubtask(id) {
    try {
      const response = await subtasksApi.toggle(id)
      if (currentTask.value) {
        const index = currentTask.value.subtasks?.findIndex(s => s.id === id)
        if (index !== -1) currentTask.value.subtasks[index] = response.data.data
      }
      return response.data.data
    } catch (err) {
      throw err
    }
  }

  async function createSubtask(data) {
    try {
      const response = await subtasksApi.create(data)
      if (currentTask.value && currentTask.value.id === data.task_id) {
        currentTask.value.subtasks = currentTask.value.subtasks || []
        currentTask.value.subtasks.push(response.data.data)
      }
      return response.data.data
    } catch (err) {
      throw err
    }
  }

  async function deleteSubtask(id) {
    try {
      await subtasksApi.delete(id)
      if (currentTask.value) {
        currentTask.value.subtasks = currentTask.value.subtasks?.filter(s => s.id !== id)
      }
    } catch (err) {
      throw err
    }
  }

  return {
    tasks,
    currentTask,
    loading,
    error,
    tasksByStatus,
    fetchTasks,
    fetchTask,
    createTask,
    updateTask,
    updateTaskStatus,
    deleteTask,
    completeTask,
    reopenTask,
    toggleSubtask,
    createSubtask,
    deleteSubtask,
  }
})
