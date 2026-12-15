import { newId } from '../../core/ids'
import { repo } from '../../core/sync/repository'

export type StudentData = {
  admission_no?: string | null
  provisional_ref: string
  first_name: string
  middle_name?: string | null
  last_name: string
  sex?: 'female' | 'male' | 'other' | null
  date_of_birth?: string | null
  level_id?: string | null
  school_class_id?: string | null
  class_colour?: string | null
  stream_name?: string | null
  student_type: 'day' | 'boarding'
  status: 'active' | 'suspended' | 'transferred' | 'completed' | 'withdrawn' | 'deceased'
  enrolled_on?: string | null
  [key: string]: unknown
}

export const students = repo<StudentData>('students')

export type NewStudentFields = Pick<StudentData, 'first_name' | 'last_name' | 'student_type' | 'status'> & Partial<Omit<StudentData, 'first_name' | 'last_name' | 'student_type' | 'status' | 'provisional_ref' | 'admission_no'>>

export async function createStudentOffline(fields: NewStudentFields): Promise<string> {
  const id = newId()
  await students.create({ ...fields, admission_no: null, provisional_ref: `LOCAL-${id.slice(-8)}` }, id)
  return id
}
